<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabel keputusan per pelanggan. DITULIS ML service; Laravel hanya membaca. */
class CustomerMlProfile extends Model
{
    protected $primaryKey = 'customer_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = [
        'reasons' => 'array', 'reference_date' => 'date', 'scored_at' => 'datetime', 'last_invoice_at' => 'datetime',
        'monetary' => 'float', 'avg_basket_value' => 'float', 'recency_ratio' => 'float', 'return_rate' => 'float',
        'churn_probability' => 'float', 'previous_churn_probability' => 'float', 'expected_loss' => 'float',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(MlSegment::class, 'segment_code', 'code');
    }

    public function rfm(): BelongsTo
    {
        return $this->belongsTo(MlRfmSegment::class, 'rfm_segment_code', 'code');
    }

    public function previousRfm(): BelongsTo
    {
        return $this->belongsTo(MlRfmSegment::class, 'previous_rfm_segment_code', 'code');
    }
}
