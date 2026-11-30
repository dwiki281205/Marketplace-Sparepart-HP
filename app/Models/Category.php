<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'icon'];

    /**
     * Relasi ke produk-produk dalam kategori ini.
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}

