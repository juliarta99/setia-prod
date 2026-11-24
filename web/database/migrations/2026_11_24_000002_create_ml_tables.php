<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel hasil ML & katalog model. DITULIS oleh ML service (Python), DIBACA oleh Laravel.
 * Kolom harus sama dengan ml-service/ml_service/db.py dan DATABASE_SCHEMA.md §4-6.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ml_model_versions', function (Blueprint $t) {
            $t->string('version', 32)->primary();
            $t->string('status', 10)->index();            // active | candidate | rejected | archived
            $t->string('churn_algorithm', 40)->nullable();
            $t->decimal('churn_test_auc', 5, 4)->nullable();
            $t->decimal('churn_threshold', 5, 4)->nullable();
            $t->unsignedTinyInteger('segment_k')->nullable();
            $t->decimal('segment_silhouette', 5, 4)->nullable();
            $t->integer('rules_count')->nullable();
            $t->decimal('rules_hit_at5', 5, 4)->nullable();
            $t->json('rfm_edges')->nullable();
            $t->json('gate_result')->nullable();
            $t->json('metadata')->nullable();
            $t->dateTime('created_at')->nullable();
            $t->dateTime('activated_at')->nullable();
        });

        Schema::create('ml_segments', function (Blueprint $t) {
            $t->string('code', 16)->primary();
            $t->string('name', 80);
            $t->text('description')->nullable();
            $t->string('dominant_rfm_segment_code', 32)->nullable();
            $t->text('default_action')->nullable();
            $t->json('median_profile')->nullable();
            $t->integer('customer_count')->nullable();
            $t->decimal('revenue_share', 5, 4)->nullable();
            $t->unsignedTinyInteger('sort_order')->default(9);
            $t->string('model_version', 32)->nullable();
        });

        Schema::create('ml_rfm_segments', function (Blueprint $t) {
            $t->string('code', 32)->primary();
            $t->string('name_en', 40);
            $t->string('name_id', 40);
            $t->unsignedTinyInteger('r_min');
            $t->unsignedTinyInteger('r_max');
            $t->unsignedTinyInteger('fm_min');
            $t->unsignedTinyInteger('fm_max');
            $t->string('action_group', 12);                 // pertahankan | kembangkan | ingatkan | selamatkan | bangunkan
            $t->text('strategy');
            $t->string('source', 200);
            $t->unsignedTinyInteger('sort_order');
        });

        Schema::create('ml_priority_rules', function (Blueprint $t) {
            $t->string('value_tier', 8);
            $t->string('risk_level', 8);
            $t->string('urgency', 8);
            $t->unsignedSmallInteger('sla_days')->nullable();
            $t->string('sla_label', 60);
            $t->primary(['value_tier', 'risk_level']);
        });

        Schema::create('customer_ml_profiles', function (Blueprint $t) {
            $t->unsignedBigInteger('customer_id')->primary();
            $t->string('model_version', 32)->nullable();
            $t->date('reference_date')->nullable();
            $t->dateTime('scored_at')->nullable();
            // fitur
            $t->integer('recency');
            $t->integer('frequency');
            $t->decimal('monetary', 12, 2);
            $t->decimal('avg_basket_value', 10, 2)->nullable();
            $t->integer('unique_products')->nullable();
            $t->integer('tenure_days')->nullable();
            $t->integer('customer_age')->nullable();
            $t->decimal('recency_ratio', 10, 3)->nullable();
            $t->decimal('return_rate', 5, 4)->nullable();
            $t->dateTime('last_invoice_at')->nullable();
            // lapisan 1: segmen
            $t->string('segment_code', 16)->nullable()->index();
            // lapisan 2: matriks RFM
            $t->unsignedTinyInteger('r_score');
            $t->unsignedTinyInteger('f_score');
            $t->unsignedTinyInteger('m_score');
            $t->unsignedTinyInteger('fm_score');
            $t->string('rfm_segment_code', 32)->index();
            // lapisan 3: risiko & urgensi
            $t->decimal('churn_probability', 6, 4);
            $t->unsignedTinyInteger('churn_label');
            $t->string('risk_level', 8)->index();
            $t->string('value_tier', 8);
            $t->string('urgency', 8);
            $t->unsignedTinyInteger('urgency_order');
            $t->decimal('expected_loss', 12, 2);
            // penjelasan & perubahan
            $t->json('reasons')->nullable();
            $t->string('previous_rfm_segment_code', 32)->nullable();
            $t->string('previous_urgency', 8)->nullable();
            $t->decimal('previous_churn_probability', 6, 4)->nullable();
            $t->dateTime('updated_at')->nullable();
            $t->index(['urgency_order', 'expected_loss'], 'idx_queue');
            $t->index(['r_score', 'fm_score']);
        });

        Schema::create('ml_prediction_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id');
            $t->string('model_version', 32)->nullable();
            $t->string('triggered_by', 10);                 // nightly | invoice | manual | retrain | import
            $t->unsignedBigInteger('invoice_id')->nullable();
            $t->decimal('churn_probability', 6, 4);
            $t->string('risk_level', 8);
            $t->string('segment_code', 16)->nullable();
            $t->string('rfm_segment_code', 32)->nullable();
            $t->string('urgency', 8)->nullable();
            $t->unsignedTinyInteger('r_score')->nullable();
            $t->unsignedTinyInteger('fm_score')->nullable();
            $t->dateTime('created_at')->index();
            $t->index(['customer_id', 'created_at']);
        });

        Schema::create('ml_association_rules', function (Blueprint $t) {
            $t->id();
            $t->string('model_version', 32)->index();
            $t->json('antecedents');
            $t->json('consequents');
            $t->string('antecedent_key', 255)->index();
            $t->decimal('support', 8, 5);
            $t->decimal('confidence', 8, 5);
            $t->decimal('lift', 10, 3);
        });

        Schema::create('ml_popular_products', function (Blueprint $t) {
            $t->id();
            $t->string('model_version', 32);
            $t->unsignedSmallInteger('rank');
            $t->string('description', 255);
        });

        Schema::create('ml_job_runs', function (Blueprint $t) {
            $t->id();
            $t->string('job_name', 30);
            $t->string('status', 10);                       // running | success | failed | skipped
            $t->string('triggered_by', 20)->nullable();
            $t->integer('rows_affected')->nullable();
            $t->text('message')->nullable();
            $t->dateTime('started_at')->index();
            $t->dateTime('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['ml_job_runs', 'ml_popular_products', 'ml_association_rules', 'ml_prediction_logs',
            'customer_ml_profiles', 'ml_priority_rules', 'ml_rfm_segments', 'ml_segments', 'ml_model_versions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
