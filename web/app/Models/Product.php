<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['stock_code', 'description', 'unit_price', 'is_active'];

    protected $casts = ['unit_price' => 'float', 'is_active' => 'boolean'];
}
