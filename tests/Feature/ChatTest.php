<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private function createProductFor(User $seller): Product
    {
        $category = Category::create([
            'name' => 'Baterai',
            'slug' => 'baterai-' . uniqid(),
            'icon' => '🔋',
        ]);

        $brand = Brand::create([
            'name' => 'Samsung-' . uniqid(),
        ]);

        return Product::create([
            'user_id'       => $seller->id,
            'category_id'   => $category->id,
            'brand_id'      => $brand->id,
            'name'          => 'Baterai S24 Original',
            'price'         => 350000,
            'condition'     => 'new',
            'status'        => 'active',
            'location_area' => 'Padang',
        ]);
    }

    public function test_guests_cannot_access_chat_routes(): void
    {
        $this->get('/chat')->assertRedirect('/login');
        $this->post('/chat/start', ['product_id' => 1])->assertRedirect('/login');
    }

    public function test_buyer_can_start_chat_and_reuse_existing_conversation(): void
    {
        $seller  = User::factory()->create();
        $buyer   = User::factory()->create();
        $product = $this->createProductFor($seller);

        // Mulai chat pertama
        $response = $this->actingAs($buyer)->post('/chat/start', [
            'product_id' => $product->id,
            'message'    => 'Halo, apakah ini masih ada?',
        ]);

        $conv = Conversation::first();
        $this->assertNotNull($conv);
        $response->assertRedirect(route('chat.show', $conv->id));
        $this->assertEquals($buyer->id, $conv->buyer_id);
        $this->assertEquals($seller->id, $conv->seller_id);
        $this->assertEquals('open', $conv->status);
        $this->assertDatabaseCount('messages', 1);

        // Kirim pesan kedua lewat start -> harus tetap 1 conversation (unique product_id + buyer_id)
        $this->actingAs($buyer)->post('/chat/start', [
            'product_id' => $product->id,
            'message'    => 'Bisa COD di depan UNP?',
        ])->assertRedirect(route('chat.show', $conv->id));

        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('messages', 2);
    }

    public function test_seller_cannot_start_chat_on_own_product(): void
    {
        $seller  = User::factory()->create();
        $product = $this->createProductFor($seller);

        $this->actingAs($seller)->post('/chat/start', [
            'product_id' => $product->id,
            'message'    => 'Halo',
        ])->assertStatus(422);
    }

    public function test_only_participants_can_view_send_and_poll_conversation(): void
    {
        $seller   = User::factory()->create();
        $buyer    = User::factory()->create();
        $outsider = User::factory()->create();
        $product  = $this->createProductFor($seller);

        $conv = Conversation::create([
            'product_id' => $product->id,
            'buyer_id'   => $buyer->id,
            'seller_id'  => $seller->id,
            'status'     => 'open',
        ]);

        $firstMsg = Message::create([
            'conversation_id' => $conv->id,
            'sender_id'       => $buyer->id,
            'body'            => 'Halo, masih ada?',
        ]);

        // Outsider ditolak
        $this->actingAs($outsider)->get("/chat/{$conv->id}")->assertStatus(403);
        $this->actingAs($outsider)->post("/chat/{$conv->id}/messages", ['body' => 'Hai'])->assertStatus(403);
        $this->actingAs($outsider)->get("/chat/{$conv->id}/poll")->assertStatus(403);

        // Seller buka chat -> pesan buyer ditandai is_read = true
        $this->actingAs($seller)->get("/chat/{$conv->id}")->assertStatus(200);
        $this->assertTrue($firstMsg->fresh()->is_read);

        // Seller balas
        $sendRes = $this->actingAs($seller)->postJson("/chat/{$conv->id}/messages", [
            'body' => 'Masih ada kak, silakan.',
        ]);
        $sendRes->assertStatus(200)->assertJsonFragment(['body' => 'Masih ada kak, silakan.']);
        $replyId = $sendRes->json('id');

        // Buyer poll dengan last_id = firstMsg->id
        $pollRes = $this->actingAs($buyer)->getJson("/chat/{$conv->id}/poll?last_id={$firstMsg->id}");
        $pollRes->assertStatus(200)
            ->assertJsonCount(1, 'messages')
            ->assertJsonFragment(['id' => $replyId, 'status' => 'open']);
    }

    public function test_seller_can_mark_sold_and_buyer_can_rate(): void
    {
        $seller  = User::factory()->create(['rating' => 0, 'total_sales' => 0]);
        $buyer1  = User::factory()->create();
        $buyer2  = User::factory()->create();
        $product1 = $this->createProductFor($seller);
        $product2 = $this->createProductFor($seller);

        $conv1 = Conversation::create([
            'product_id' => $product1->id,
            'buyer_id'   => $buyer1->id,
            'seller_id'  => $seller->id,
            'status'     => 'open',
        ]);

        // Buyer tidak bisa rate sebelum sold, dan tidak bisa markSold
        $this->actingAs($buyer1)->patchJson("/chat/{$conv1->id}/sold")->assertStatus(403);
        $this->actingAs($buyer1)->postJson("/chat/{$conv1->id}/rate", ['rating' => 5])->assertStatus(422);

        // Seller mark sold
        $this->actingAs($seller)->patchJson("/chat/{$conv1->id}/sold")
            ->assertStatus(200)
            ->assertJson(['status' => 'sold']);

        $this->assertEquals('sold', $conv1->fresh()->status);
        $this->assertEquals('sold', $product1->fresh()->status);
        $this->assertEquals(1, $seller->fresh()->total_sales);

        // Seller tidak boleh memberi rating
        $this->actingAs($seller)->postJson("/chat/{$conv1->id}/rate", ['rating' => 5])->assertStatus(403);

        // Buyer 1 beri rating 5
        $this->actingAs($buyer1)->postJson("/chat/{$conv1->id}/rate", ['rating' => 5])
            ->assertStatus(200)
            ->assertJson(['rating' => 5]);

        $this->assertEquals(5.0, (float) $seller->fresh()->rating);

        // Tidak boleh rate dua kali
        $this->actingAs($buyer1)->postJson("/chat/{$conv1->id}/rate", ['rating' => 1])->assertStatus(422);

        // Transaksi kedua buyer2 beri rating 4 -> rata-rata (5 + 4) / 2 = 4.5
        $conv2 = Conversation::create([
            'product_id' => $product2->id,
            'buyer_id'   => $buyer2->id,
            'seller_id'  => $seller->id,
            'status'     => 'open',
        ]);
        $this->actingAs($seller)->patchJson("/chat/{$conv2->id}/sold")->assertStatus(200);
        $this->actingAs($buyer2)->postJson("/chat/{$conv2->id}/rate", ['rating' => 4])->assertStatus(200);

        $this->assertEquals(2, $seller->fresh()->total_sales);
        $this->assertEquals(4.5, (float) $seller->fresh()->rating);
    }
}
