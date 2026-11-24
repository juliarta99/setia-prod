<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ditulis ML service (setia:sync). Laravel hanya membaca. */
class MlModelVersion extends Model
{
    protected $table = 'ml_model_versions';

    protected $primaryKey = 'version';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $casts = ['rfm_edges' => 'array', 'gate_result' => 'array', 'metadata' => 'array', 'created_at' => 'datetime', 'activated_at' => 'datetime', 'churn_test_auc' => 'float', 'churn_threshold' => 'float', 'segment_silhouette' => 'float', 'rules_hit_at5' => 'float'];
}
