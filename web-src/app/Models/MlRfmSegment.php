<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ditulis ML service (setia:sync). Laravel hanya membaca. */
class MlRfmSegment extends Model
{
    protected $table = 'ml_rfm_segments';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = [];
}
