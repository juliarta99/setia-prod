<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ditulis ML service (setia:sync). Laravel hanya membaca. */
class MlSegment extends Model
{
    protected $table = 'ml_segments';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = ['median_profile' => 'array', 'revenue_share' => 'float'];
}
