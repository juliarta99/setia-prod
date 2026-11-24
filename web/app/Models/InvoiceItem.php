<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['invoice_id', 'product_id', 'stock_code', 'description', 'quantity', 'unit_price', 'line_total'];

    protected $casts = ['unit_price' => 'float', 'line_total' => 'float'];
}
