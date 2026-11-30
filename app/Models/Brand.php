<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    /**
     * Relasi ke produk yang berada di bawah brand ini.
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}

