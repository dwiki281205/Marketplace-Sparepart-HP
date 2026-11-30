<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SellerProductController extends Controller
{
    // ── HELPER: pastikan produk milik user yang login ─────────────────────────
    private function authorize(Product $product): void
    {
        abort_if(
            $product->user_id !== auth()->id(),
            403,
            'Akses ditolak: produk ini bukan milik Anda.'
        );
    }

    // ── HELPER: simpan & hapus gambar ─────────────────────────────────────────
    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }
        $path = $request->file('image')->store('products', 'public');
        return Storage::url($path);   // "/storage/products/xxx.jpg"
    }

    private function deleteOldImage(?string $imageUrl): void
    {
        if ($imageUrl && str_starts_with($imageUrl, '/storage/')) {
            $relative = str_replace('/storage/', '', $imageUrl);
            Storage::disk('public')->delete($relative);
        }
    }

    // ── RULES ─────────────────────────────────────────────────────────────────
    private function rules(bool $imageRequired = false): array
    {
        return [
            'name'          => 'required|string|max:255',
            'brand_id'      => 'nullable|exists:brands,id',
            'category_id'   => 'nullable|exists:categories,id',
            'price'         => 'required|integer|min:0',
            'condition'     => 'required|in:new,used',
            'location_area' => 'nullable|string|max:255',
            'description'   => 'nullable|string|max:3000',
            'image'         => ($imageRequired ? 'required' : 'nullable')
                               . '|image|mimes:jpeg,jpg,png,webp|max:2048',
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // INDEX
    // ─────────────────────────────────────────────────────────────────────────
    public function index()
    {
        $products = Product::query()
            ->where('user_id', auth()->id())
            ->with(['category', 'brand'])
            ->latest()
            ->get();

        $stats = [
            'total'    => $products->count(),
            'active'   => $products->where('status', 'active')->count(),
            'sold'     => $products->where('status', 'sold')->count(),
            'inactive' => $products->where('status', 'inactive')->count(),
        ];

        return Inertia::render('Seller/Product/Index', compact('products', 'stats'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CREATE
    // ─────────────────────────────────────────────────────────────────────────
    public function create()
    {
        return Inertia::render('Seller/Product/Create', [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'icon']),
            'brands'     => Brand::orderBy('name')->get(['id', 'name']),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // STORE
    // ─────────────────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $imageUrl = $this->storeImage($request);

        auth()->user()->products()->create([
            'name'          => $data['name'],
            'brand_id'      => $data['brand_id']      ?? null,
            'category_id'   => $data['category_id']   ?? null,
            'price'         => $data['price'],
            'condition'     => $data['condition'],
            'status'        => 'active',
            'location_area' => $data['location_area']  ?? auth()->user()->location,
            'description'   => $data['description']    ?? null,
            'image_url'     => $imageUrl,
        ]);

        return redirect()
            ->route('seller.products.index')
            ->with('success', '✅ Suku cadang berhasil ditayangkan ke katalog.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // EDIT
    // ─────────────────────────────────────────────────────────────────────────
    public function edit(Product $product)
    {
        $this->authorize($product);

        return Inertia::render('Seller/Product/Edit', [
            'product'    => $product->load(['category', 'brand']),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'icon']),
            'brands'     => Brand::orderBy('name')->get(['id', 'name']),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // UPDATE
    // ─────────────────────────────────────────────────────────────────────────
    public function update(Request $request, Product $product)
    {
        $this->authorize($product);

        $data = $request->validate(array_merge($this->rules(), [
            'status' => 'required|in:active,sold,inactive',
        ]));

        // Ganti foto jika ada upload baru
        if ($request->hasFile('image')) {
            $this->deleteOldImage($product->image_url);
            $data['image_url'] = $this->storeImage($request);
        }

        // Jangan simpan key 'image' (file object) ke kolom database
        unset($data['image']);

        $product->update($data);

        return redirect()
            ->route('seller.products.index')
            ->with('success', '✅ Data suku cadang berhasil diperbarui.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DESTROY
    // ─────────────────────────────────────────────────────────────────────────
    public function destroy(Product $product)
    {
        $this->authorize($product);
        $this->deleteOldImage($product->image_url);
        $product->delete();

        return redirect()
            ->route('seller.products.index')
            ->with('success', '🗑️ Produk berhasil dihapus dari inventaris.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // TOGGLE STATUS (quick action)
    // ─────────────────────────────────────────────────────────────────────────
    public function toggleStatus(Product $product)
    {
        $this->authorize($product);

        $newStatus = $product->status === 'active' ? 'sold' : 'active';
        $product->update(['status' => $newStatus]);

        return back()->with(
            'success',
            $newStatus === 'active'
                ? '🟢 Produk kembali aktif dijual.'
                : '🔵 Produk ditandai sebagai Terjual.'
        );
    }
}
