<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Kategori ─────────────────────────────────────────────
        $categories = [
            ['name' => 'Baterai',       'slug' => 'baterai',       'icon' => '🔋'],
            ['name' => 'Layar / LCD',   'slug' => 'layar-lcd',     'icon' => '📱'],
            ['name' => 'Housing',       'slug' => 'housing',       'icon' => '🛡️'],
            ['name' => 'Kamera',        'slug' => 'kamera',        'icon' => '📷'],
            ['name' => 'Charger',       'slug' => 'charger',       'icon' => '🔌'],
            ['name' => 'Speaker / Mic', 'slug' => 'speaker-mic',   'icon' => '🔊'],
            ['name' => 'IC / Chip',     'slug' => 'ic-chip',       'icon' => '🔬'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }

        $catIds = Category::pluck('id', 'slug');

        // ── 2. Merek HP (Brands) ────────────────────────────────────
        $brands = [
            ['name' => 'iPhone'],
            ['name' => 'Samsung'],
            ['name' => 'Xiaomi'],
            ['name' => 'Oppo'],
            ['name' => 'Vivo'],
            ['name' => 'Infinix'],
        ];

        foreach ($brands as $b) {
            Brand::firstOrCreate(['name' => $b['name']], $b);
        }

        $brandIds = Brand::pluck('id', 'name');

        // ── 3a. Akun Administrator ──────────────────────────────────
        User::updateOrCreate(
            ['email' => 'admin@repart.test'],
            [
                'name'              => 'Administrator RePart',
                'password'          => Hash::make('password'),
                'role'              => 'admin',
                'rating'            => 5.0,
                'total_sales'       => 0,
                'phone_number'      => '081100000000',
                'location'          => 'Kantor Pusat',
                'email_verified_at' => now(),
            ]
        );

        // ── 3b. Penjual (Users) ─────────────────────────────────────
        $sellers = [
            ['name' => 'Toko Reza Parts',  'email' => 'reza@example.com',  'location_area' => 'Mangga Dua, Jakarta', 'rating' => 4.8, 'total_sales' => 142, 'phone_number' => '081234567890'],
            ['name' => 'Budi Cell',         'email' => 'budi@example.com',  'location_area' => 'ITC Roxy, Jakarta',   'rating' => 4.9, 'total_sales' => 285, 'phone_number' => '081398765432'],
            ['name' => 'Sinar Handphone',   'email' => 'sinar@example.com', 'location_area' => 'Pasar Baru, Bandung', 'rating' => 4.7, 'total_sales' => 89,  'phone_number' => '082155566778'],
            ['name' => 'Murah Parts ID',    'email' => 'murah@example.com', 'location_area' => 'Glodok, Jakarta',     'rating' => 5.0, 'total_sales' => 310, 'phone_number' => '085711223344'],
            ['name' => 'Galaxy Spare',      'email' => 'galaxy@example.com','location_area' => 'Surabaya',            'rating' => 4.6, 'total_sales' => 64,  'phone_number' => '087899887766'],
        ];

        $sellerModels = [];
        foreach ($sellers as $data) {
            $location = $data['location_area'];
            $rating = $data['rating'];
            $totalSales = $data['total_sales'];
            $phone = $data['phone_number'];
            unset($data['location_area']);
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name'         => $data['name'],
                    'password'     => Hash::make('password'),
                    'role'         => 'user',
                    'rating'       => $rating,
                    'total_sales'  => $totalSales,
                    'phone_number' => $phone,
                    'location'     => $location,
                ]
            );
            $user->_location = $location;
            $sellerModels[]  = [$user, $location];
        }

        // ── 4. Produk dummy dengan Kategori & Brand ─────────────────
        $products = [
            // Baterai
            ['name' => 'Baterai iPhone 15 Pro Max Original',    'price' => 850000,   'category_slug' => 'baterai',    'brand' => 'iPhone',  'condition' => 'new',  'seller_idx' => 0,
             'image_url' => 'https://placehold.co/400x400/1e293b/94a3b8?text=Baterai+iPhone'],
            ['name' => 'Baterai Samsung S24 Ultra Grade A',      'price' => 320000,   'category_slug' => 'baterai',    'brand' => 'Samsung', 'condition' => 'used', 'seller_idx' => 1,
             'image_url' => 'https://placehold.co/400x400/0f172a/64748b?text=Baterai+S24'],
            ['name' => 'Baterai Xiaomi 14 BM5P Original',        'price' => 190000,   'category_slug' => 'baterai',    'brand' => 'Xiaomi',  'condition' => 'new',  'seller_idx' => 3,
             'image_url' => 'https://placehold.co/400x400/1e293b/94a3b8?text=Baterai+Xiaomi'],

            // Layar
            ['name' => 'LCD iPhone 13 Oled Incell AAA+',        'price' => 1200000,  'category_slug' => 'layar-lcd',  'brand' => 'iPhone',  'condition' => 'new',  'seller_idx' => 0,
             'image_url' => 'https://placehold.co/400x400/172554/60a5fa?text=LCD+iPhone13'],
            ['name' => 'Touchscreen Samsung A55 Original',       'price' => 780000,   'category_slug' => 'layar-lcd',  'brand' => 'Samsung', 'condition' => 'new',  'seller_idx' => 2,
             'image_url' => 'https://placehold.co/400x400/172554/60a5fa?text=LCD+A55'],
            ['name' => 'LCD Redmi Note 13 Fullset Ori',          'price' => 420000,   'category_slug' => 'layar-lcd',  'brand' => 'Xiaomi',  'condition' => 'new',  'seller_idx' => 4,
             'image_url' => 'https://placehold.co/400x400/172554/93c5fd?text=LCD+Redmi'],

            // Housing
            ['name' => 'Housing Back Cover iPhone 14 Pro Titan', 'price' => 1500000,  'category_slug' => 'housing',    'brand' => 'iPhone',  'condition' => 'new',  'seller_idx' => 0,
             'image_url' => 'https://placehold.co/400x400/1a1a2e/a78bfa?text=Housing+iPhone'],
            ['name' => 'Casing Samsung S23 FE Original',         'price' => 350000,   'category_slug' => 'housing',    'brand' => 'Samsung', 'condition' => 'used', 'seller_idx' => 3,
             'image_url' => 'https://placehold.co/400x400/1a1a2e/c4b5fd?text=Housing+S23'],

            // Kamera
            ['name' => 'Kamera Belakang iPhone 12 48MP',         'price' => 650000,   'category_slug' => 'kamera',     'brand' => 'iPhone',  'condition' => 'new',  'seller_idx' => 1,
             'image_url' => 'https://placehold.co/400x400/052e16/4ade80?text=Kamera+iPhone12'],
            ['name' => 'Lensa Kamera Xiaomi 13 Ultra 50MP',      'price' => 480000,   'category_slug' => 'kamera',     'brand' => 'Xiaomi',  'condition' => 'used', 'seller_idx' => 4,
             'image_url' => 'https://placehold.co/400x400/052e16/86efac?text=Kamera+Xiaomi'],

            // Charger
            ['name' => 'Charger 65W GaN USB-C Multi Port',       'price' => 185000,   'category_slug' => 'charger',    'brand' => null,      'condition' => 'new',  'seller_idx' => 2,
             'image_url' => 'https://placehold.co/400x400/1c1917/fb923c?text=Charger+65W'],
            ['name' => 'Kabel Data USB-C 240W Braided 2m',       'price' => 75000,    'category_slug' => 'charger',    'brand' => null,      'condition' => 'new',  'seller_idx' => 3,
             'image_url' => 'https://placehold.co/400x400/1c1917/fdba74?text=Kabel+USB-C'],

            // Speaker / Mic
            ['name' => 'Speaker Earpiece iPhone 15 Original',    'price' => 220000,   'category_slug' => 'speaker-mic','brand' => 'iPhone',  'condition' => 'new',  'seller_idx' => 0,
             'image_url' => 'https://placehold.co/400x400/0c0a09/f59e0b?text=Speaker+iPhone'],
            ['name' => 'Microphone Samsung A54 Original',         'price' => 95000,    'category_slug' => 'speaker-mic','brand' => 'Samsung', 'condition' => 'used', 'seller_idx' => 1,
             'image_url' => 'https://placehold.co/400x400/0c0a09/fbbf24?text=Mic+A54'],

            // IC / Chip
            ['name' => 'IC Baseband iPhone 14 Pro Ori',          'price' => 2800000,  'category_slug' => 'ic-chip',    'brand' => 'iPhone',  'condition' => 'used', 'seller_idx' => 0,
             'image_url' => 'https://placehold.co/400x400/0f0f23/818cf8?text=IC+Baseband'],
            ['name' => 'PMIC iPhone 13 Power IC',                 'price' => 1750000,  'category_slug' => 'ic-chip',    'brand' => 'iPhone',  'condition' => 'used', 'seller_idx' => 3,
             'image_url' => 'https://placehold.co/400x400/0f0f23/a5b4fc?text=IC+PMIC'],
        ];

        foreach ($products as $p) {
            [$seller, $location] = $sellerModels[$p['seller_idx']];
            Product::firstOrCreate(
                ['name' => $p['name'], 'user_id' => $seller->id],
                [
                    'user_id'       => $seller->id,
                    'category_id'   => $catIds[$p['category_slug']] ?? null,
                    'brand_id'      => isset($p['brand']) ? ($brandIds[$p['brand']] ?? null) : null,
                    'price'         => $p['price'],
                    'condition'     => $p['condition'],
                    'status'        => 'active',
                    'description'   => "Suku cadang original/grade terbaik: {$p['name']}. Garansi tes saat perjumpaan COD.",
                    'location_area' => $location,
                    'image_url'     => $p['image_url'],
                ]
            );
        }
    }
}
