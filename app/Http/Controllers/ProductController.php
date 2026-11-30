<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    /**
     * Tampilkan katalog produk dengan fitur pencarian & filter kategori / brand.
     */
    public function index(Request $request)
    {
        $query = Product::query()
            ->with(['seller', 'category', 'brand'])   // Eager loading relasi
            ->where('status', 'active');

        // Filter pencarian: nama atau deskripsi
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter kategori berdasarkan ID
        if ($categoryId = $request->input('category')) {
            $query->where('category_id', $categoryId);
        }

        // Filter merek (brand) berdasarkan ID
        if ($brandId = $request->input('brand_id')) {
            $query->where('brand_id', $brandId);
        }

        // Filter kondisi (new / used)
        if ($condition = $request->input('condition')) {
            $query->where('condition', $condition);
        }

        // Filter lokasi area COD
        if ($location = $request->input('location')) {
            $query->where('location_area', 'like', "%{$location}%");
        }

        $products   = $query->latest()->get();
        $categories = Category::orderBy('name')->get(['id', 'name', 'icon']);
        $brands     = Brand::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Home', [
            'products'   => $products,
            'categories' => $categories,
            'brands'     => $brands,
            'filters'    => $request->only(['search', 'category', 'brand_id', 'condition', 'location']),
        ]);
    }

    /**
     * Tampilkan halaman detail produk.
     */
    public function show(Product $product)
    {
        $product->load(['seller', 'category', 'brand']);

        return Inertia::render('Product/Show', [
            'product' => $product,
        ]);
    }
}

