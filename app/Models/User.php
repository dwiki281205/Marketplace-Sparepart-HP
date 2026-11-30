<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'rating', 'total_sales', 'phone_number', 'location'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'rating',
        'total_sales',
        'phone_number',
        'location',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'rating'            => 'decimal:1',
            'total_sales'       => 'integer',
        ];
    }

    // ── Produk yang dijual ───────────────────────────────────────────────────
    public function products()
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    // ── Chat sebagai pembeli ─────────────────────────────────────────────────
    public function buyerConversations()
    {
        return $this->hasMany(Conversation::class, 'buyer_id');
    }

    // ── Chat sebagai penjual ─────────────────────────────────────────────────
    public function sellerConversations()
    {
        return $this->hasMany(Conversation::class, 'seller_id');
    }

    // ── Semua pesan yang dikirim ─────────────────────────────────────────────
    public function messages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }
}
