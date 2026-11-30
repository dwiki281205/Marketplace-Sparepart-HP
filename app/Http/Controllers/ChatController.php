<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ChatController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // INDEX — Daftar semua percakapan user (buyer + seller), terbaru di atas
    // ─────────────────────────────────────────────────────────────────────────
    public function index()
    {
        $userId = auth()->id();

        return Inertia::render('Chat/Index', [
            'conversations' => $this->getUserConversations($userId),
            'activeConvId'  => null,
            'activeConv'    => null,
            'messages'      => [],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SHOW — Tampilkan ruang chat tertentu
    // ─────────────────────────────────────────────────────────────────────────
    public function show(Conversation $conversation)
    {
        $userId = auth()->id();
        $this->authorizeParticipant($conversation, $userId);

        // Tandai pesan dari lawan bicara sebagai sudah dibaca
        $conversation->messages()
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $conversation->load([
            'product:id,name,price,image_url,status,condition,location_area',
            'buyer:id,name,location',
            'seller:id,name,rating,total_sales,location',
        ]);

        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => $this->formatMessage($m));

        return Inertia::render('Chat/Index', [
            'conversations' => $this->getUserConversations($userId),
            'activeConvId'  => $conversation->id,
            'activeConv'    => $this->formatConversation($conversation, $userId),
            'messages'      => $messages,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // START — Mulai chat dari halaman detail produk
    // ─────────────────────────────────────────────────────────────────────────
    public function start(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'message'    => 'nullable|string|max:1000',
        ]);

        $product = Product::findOrFail($data['product_id']);
        $userId  = auth()->id();

        abort_if(
            $product->user_id === $userId,
            422,
            'Tidak bisa mengirim pesan untuk produk milik sendiri.'
        );

        $body = trim($data['message'] ?? '') ?: 'Halo, apakah ini masih ada?';

        $conversation = DB::transaction(function () use ($product, $userId, $body) {
            $conv = Conversation::firstOrCreate(
                [
                    'product_id' => $product->id,
                    'buyer_id'   => $userId,
                ],
                [
                    'seller_id' => $product->user_id,
                    'status'    => 'open',
                ]
            );

            Message::create([
                'conversation_id' => $conv->id,
                'sender_id'       => $userId,
                'body'            => $body,
            ]);

            $conv->touch();

            return $conv;
        });

        return redirect()->route('chat.show', $conversation->id);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SEND — Kirim pesan baru di ruang chat
    // ─────────────────────────────────────────────────────────────────────────
    public function send(Request $request, Conversation $conversation)
    {
        $userId = auth()->id();
        $this->authorizeParticipant($conversation, $userId);

        $data = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $msg = DB::transaction(function () use ($conversation, $userId, $data) {
            $created = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => $userId,
                'body'            => trim($data['body']),
            ]);

            $conversation->touch();

            return $created;
        });

        $msg->load('sender:id,name');

        return response()->json($this->formatMessage($msg));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POLL — Endpoint JSON ringan untuk polling pesan baru (tiap 4 detik)
    // ─────────────────────────────────────────────────────────────────────────
    public function poll(Request $request, Conversation $conversation)
    {
        $userId = auth()->id();
        $this->authorizeParticipant($conversation, $userId);

        $lastId = (int) $request->query('last_id', 0);

        $newMessages = $conversation->messages()
            ->with('sender:id,name')
            ->where('id', '>', $lastId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => $this->formatMessage($m));

        // Tandai pesan masuk sebagai sudah dibaca
        $conversation->messages()
            ->where('id', '>', $lastId)
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'messages' => $newMessages,
            'status'   => $conversation->status,
            'rating'   => $conversation->rating,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // MARK SOLD — Khusus seller_id: ubah status sold & increment total_sales
    // ─────────────────────────────────────────────────────────────────────────
    public function markSold(Conversation $conversation)
    {
        abort_if(
            $conversation->seller_id !== auth()->id(),
            403,
            'Hanya penjual yang bisa menandai terjual.'
        );
        abort_if($conversation->status === 'sold', 422, 'Sudah ditandai terjual.');

        DB::transaction(function () use ($conversation) {
            $conversation->update(['status' => 'sold']);
            $conversation->product()->update(['status' => 'sold']);
            $conversation->seller()->increment('total_sales');
        });

        return response()->json([
            'status'  => 'sold',
            'message' => 'Produk berhasil ditandai sebagai Terjual.',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RATE — Khusus buyer_id saat sold & belum di-rating (1-5)
    // ─────────────────────────────────────────────────────────────────────────
    public function rate(Request $request, Conversation $conversation)
    {
        abort_if(
            $conversation->buyer_id !== auth()->id(),
            403,
            'Hanya pembeli yang bisa memberi rating.'
        );
        abort_if(
            $conversation->status !== 'sold',
            422,
            'Rating hanya untuk transaksi yang sudah terjual.'
        );
        abort_if(
            !is_null($conversation->rating),
            422,
            'Anda sudah memberi rating untuk transaksi ini.'
        );

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
        ]);

        DB::transaction(function () use ($conversation, $data) {
            $conversation->update(['rating' => $data['rating']]);

            $avg = Conversation::where('seller_id', $conversation->seller_id)
                ->where('status', 'sold')
                ->whereNotNull('rating')
                ->avg('rating');

            $conversation->seller()->update(['rating' => round((float) $avg, 1)]);
        });

        return response()->json([
            'rating'  => (int) $data['rating'],
            'message' => 'Rating berhasil disimpan. Terima kasih!',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────
    private function authorizeParticipant(Conversation $conversation, int $userId): void
    {
        abort_if(
            $conversation->buyer_id !== $userId && $conversation->seller_id !== $userId,
            403,
            'Akses ditolak.'
        );
    }

    private function getUserConversations(int $userId)
    {
        return Conversation::with([
                'product:id,name,price,image_url,status',
                'buyer:id,name,location',
                'seller:id,name,rating,total_sales,location',
                'latestMessage',
            ])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q
                    ->where('sender_id', '!=', $userId)
                    ->where('is_read', false),
            ])
            ->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)
                  ->orWhere('seller_id', $userId);
            })
            ->orderByDesc(function ($query) {
                $query->select('created_at')
                    ->from('messages')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->orderByDesc('created_at')
                    ->limit(1);
            })
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn ($c) => $this->formatConversation($c, $userId));
    }

    private function formatConversation(Conversation $c, int $userId): array
    {
        $isBuyer     = $c->buyer_id === $userId;
        $counterpart = $isBuyer ? $c->seller : $c->buyer;

        return [
            'id'         => $c->id,
            'product_id' => $c->product_id,
            'buyer_id'   => $c->buyer_id,
            'seller_id'  => $c->seller_id,
            'status'     => $c->status,
            'rating'     => $c->rating,
            'is_buyer'   => $isBuyer,
            'product'    => $c->product ? [
                'id'            => $c->product->id,
                'name'          => $c->product->name,
                'price'         => $c->product->price,
                'image_url'     => $c->product->image_url,
                'status'        => $c->product->status,
                'condition'     => $c->product->condition ?? null,
                'location_area' => $c->product->location_area ?? null,
            ] : null,
            'counterpart' => $counterpart ? [
                'id'          => $counterpart->id,
                'name'        => $counterpart->name,
                'location'    => $counterpart->location ?? null,
                'rating'      => $counterpart->rating ?? null,
                'total_sales' => $counterpart->total_sales ?? null,
            ] : null,
            'latest_message' => $c->latestMessage ? [
                'body'       => $c->latestMessage->body,
                'sender_id'  => $c->latestMessage->sender_id,
                'created_at' => $c->latestMessage->created_at?->toISOString(),
            ] : null,
            'unread_count' => (int) ($c->unread_count ?? 0),
            'updated_at'   => $c->updated_at?->toISOString(),
        ];
    }

    private function formatMessage(Message $m): array
    {
        return [
            'id'          => $m->id,
            'sender_id'   => $m->sender_id,
            'sender_name' => $m->sender?->name ?? 'User',
            'body'        => $m->body,
            'is_read'     => $m->is_read,
            'created_at'  => $m->created_at?->toISOString(),
        ];
    }
}
