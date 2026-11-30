<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'brand_id', 'name', 'price',
        'condition', 'description', 'status', 'location_area', 'image_url',
    ];

    /**
     * Relasi ke tabel users (Penjual).
     */
    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke tabel categories.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relasi ke tabel brands (Merek HP).
     */
    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Semua percakapan tentang produk ini.
     */
    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }
}