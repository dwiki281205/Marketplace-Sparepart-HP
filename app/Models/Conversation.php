<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'buyer_id',
        'seller_id',
        'status',
        'rating',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    // ── Relasi produk ────────────────────────────────────────────────────────
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // ── Relasi buyer & seller ────────────────────────────────────────────────
    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    // ── Relasi pesan ─────────────────────────────────────────────────────────
    public function messages()
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    // ── Pesan terakhir (untuk preview di list) ───────────────────────────────
    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    // ── Jumlah pesan belum dibaca oleh user tertentu ─────────────────────────
    public function unreadCountFor(int $userId): int
    {
        return $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->count();
    }
}
