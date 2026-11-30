<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AdminController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // DASHBOARD — Ringkasan statistik, moderasi produk, user, master, & chat
    // ─────────────────────────────────────────────────────────────────────────
    public function dashboard()
    {
        $stats = [
            'total_users'         => User::count(),
            'total_products'      => Product::count(),
            'total_conversations' => Conversation::count(),
            'total_sold'          => Conversation::where('status', 'sold')->count(),
        ];

        $users = User::withCount('products')
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->latest()
            ->get([
                'id', 'name', 'email', 'role', 'rating',
                'total_sales', 'phone_number', 'location', 'created_at',
            ]);

        $products = Product::with([
                'seller:id,name,email',
                'brand:id,name',
                'category:id,name,icon',
            ])
            ->latest()
            ->get();

        $conversations = Conversation::with([
                'product:id,name,price,image_url,status',
                'buyer:id,name,email',
                'seller:id,name,email',
            ])
            ->withCount('messages')
            ->latest()
            ->get();

        $brands = Brand::withCount('products')
            ->orderBy('name')
            ->get();

        $categories = Category::withCount('products')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats'         => $stats,
            'users'         => $users,
            'products'      => $products,
            'conversations' => $conversations,
            'brands'        => $brands,
            'categories'    => $categories,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // MODERASI PRODUK — Hapus listing beserta foto di storage
    // ─────────────────────────────────────────────────────────────────────────
    public function destroyProduct(Product $product)
    {
        $name = $product->name;
        $this->deleteProductImage($product->image_url);
        $product->delete();

        return back()->with('success', "🗑️ Produk \"{$name}\" berhasil dihapus.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // KELOLA USER — Hapus user (cegah hapus akun sendiri)
    // ─────────────────────────────────────────────────────────────────────────
    public function destroyUser(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', '⚠️ Anda tidak dapat menghapus akun admin yang sedang digunakan.');
        }

        // Bersihkan foto produk milik user sebelum cascade delete
        foreach ($user->products()->get(['image_url']) as $product) {
            $this->deleteProductImage($product->image_url);
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "🗑️ Akun \"{$name}\" berhasil dihapus.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DATA MASTER: MEREK HP (BRAND)
    // ─────────────────────────────────────────────────────────────────────────
    public function storeBrand(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:brands,name',
        ], [
            'name.required' => 'Nama merek HP wajib diisi.',
            'name.unique'   => 'Merek HP tersebut sudah terdaftar.',
        ]);

        $brand = Brand::create(['name' => trim($data['name'])]);

        return back()->with('success', "✅ Merek \"{$brand->name}\" berhasil ditambahkan.");
    }

    public function destroyBrand(Brand $brand)
    {
        $name = $brand->name;
        $brand->delete();

        return back()->with('success', "🗑️ Merek \"{$name}\" berhasil dihapus.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DATA MASTER: KATEGORI SPAREPART (CATEGORY)
    // ─────────────────────────────────────────────────────────────────────────
    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'icon' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique'   => 'Kategori tersebut sudah terdaftar.',
        ]);

        $name = trim($data['name']);
        $baseSlug = Str::slug($name) ?: 'kategori';
        $slug = $baseSlug;
        $counter = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $category = Category::create([
            'name' => $name,
            'slug' => $slug,
            'icon' => trim($data['icon'] ?? '') ?: '📦',
        ]);

        return back()->with('success', "✅ Kategori \"{$category->name}\" berhasil ditambahkan.");
    }

    public function destroyCategory(Category $category)
    {
        $name = $category->name;
        $category->delete();

        return back()->with('success', "🗑️ Kategori \"{$name}\" berhasil dihapus.");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPER: Hapus file foto produk dari public disk jika lokal
    // ─────────────────────────────────────────────────────────────────────────
    private function deleteProductImage(?string $imageUrl): void
    {
        if ($imageUrl && str_starts_with($imageUrl, '/storage/')) {
            $relative = str_replace('/storage/', '', $imageUrl);
            Storage::disk('public')->delete($relative);
        }
    }
}
