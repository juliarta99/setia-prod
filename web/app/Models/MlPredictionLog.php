<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MlPredictionLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = ['created_at' => 'datetime', 'churn_probability' => 'float'];
}
