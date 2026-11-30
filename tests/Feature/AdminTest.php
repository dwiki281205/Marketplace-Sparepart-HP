<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_and_guests_cannot_access_admin_panel(): void
    {
        $regularUser = User::factory()->create(['role' => 'user']);
        $otherUser   = User::factory()->create(['role' => 'user']);

        // Guest -> redirect login
        $this->get('/admin/dashboard')->assertRedirect('/login');

        // User biasa -> 403 Forbidden
        $this->actingAs($regularUser)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($regularUser)->post('/admin/brands', ['name' => 'TestBrand'])->assertStatus(403);
        $this->actingAs($regularUser)->post('/admin/categories', ['name' => 'TestCat'])->assertStatus(403);
        $this->actingAs($regularUser)->delete("/admin/users/{$otherUser->id}")->assertStatus(403);
    }

    public function test_admin_can_view_dashboard_with_accurate_stats(): void
    {
        $admin  = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'user']);
        $buyer  = User::factory()->create(['role' => 'user']);

        $cat     = Category::create(['name' => 'LCD', 'slug' => 'lcd', 'icon' => '📱']);
        $brand   = Brand::create(['name' => 'iPhone']);
        $product = Product::create([
            'user_id'       => $seller->id,
            'category_id'   => $cat->id,
            'brand_id'      => $brand->id,
            'name'          => 'LCD iPhone 15',
            'price'         => 1500000,
            'condition'     => 'new',
            'status'        => 'sold',
            'location_area' => 'Padang',
        ]);

        Conversation::create([
            'product_id' => $product->id,
            'buyer_id'   => $buyer->id,
            'seller_id'  => $seller->id,
            'status'     => 'sold',
            'rating'     => 5,
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.total_users', 3)
            ->where('stats.total_products', 1)
            ->where('stats.total_conversations', 1)
            ->where('stats.total_sold', 1)
        );
    }

    public function test_admin_can_delete_product_and_its_local_image(): void
    {
        Storage::fake('public');

        $admin  = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'user']);

        $file = UploadedFile::fake()->image('part.jpg');
        $path = $file->store('products', 'public');

        $product = Product::create([
            'user_id'   => $seller->id,
            'name'      => 'Produk Melanggar',
            'price'     => 100000,
            'condition' => 'used',
            'status'    => 'active',
            'image_url' => '/storage/' . $path,
        ]);

        Storage::disk('public')->assertExists($path);

        $this->actingAs($admin)
            ->delete("/admin/products/{$product->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_admin_can_delete_other_users_but_cannot_delete_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user  = User::factory()->create(['role' => 'user']);

        // Cegah hapus akun sendiri
        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Hapus user lain berhasil
        $this->actingAs($admin)
            ->delete("/admin/users/{$user->id}")
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_can_manage_brands_and_categories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Tambah & validasi unik Brand
        $this->actingAs($admin)->post('/admin/brands', ['name' => 'Realme'])->assertSessionHas('success');
        $this->assertDatabaseHas('brands', ['name' => 'Realme']);

        $this->actingAs($admin)->post('/admin/brands', ['name' => 'Realme'])->assertSessionHasErrors('name');

        $brand = Brand::where('name', 'Realme')->first();
        $this->actingAs($admin)->delete("/admin/brands/{$brand->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);

        // Tambah & validasi unik Category
        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Kabel Fleksibel',
            'icon' => '🔌',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'name' => 'Kabel Fleksibel',
            'slug' => 'kabel-fleksibel',
            'icon' => '🔌',
        ]);

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Kabel Fleksibel',
        ])->assertSessionHasErrors('name');

        $cat = Category::where('slug', 'kabel-fleksibel')->first();
        $this->actingAs($admin)->delete("/admin/categories/{$cat->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);
    }
}
