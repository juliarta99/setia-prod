<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MlAssociationRule extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = ['antecedents' => 'array', 'consequents' => 'array', 'support' => 'float', 'confidence' => 'float', 'lift' => 'float'];
}
