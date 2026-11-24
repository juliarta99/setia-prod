<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catatan tindak lanjut tim retensi (milik Laravel). DATABASE_SCHEMA.md §7. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retention_actions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id');
            $t->foreignId('user_id')->constrained('users');
            $t->string('urgency_at_action', 8)->nullable();
            $t->string('rfm_segment_code', 32)->nullable();
            $t->enum('channel', ['email', 'telepon', 'whatsapp', 'voucher', 'lainnya']);
            $t->enum('status', ['direncanakan', 'dihubungi', 'berhasil', 'tidak_respons'])->default('dihubungi');
            $t->text('note')->nullable();
            $t->date('due_at')->nullable();
            $t->dateTime('done_at')->nullable();
            $t->timestamps();
            $t->index(['customer_id', 'created_at']);
            $t->index(['status', 'due_at']);
            $t->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retention_actions');
    }
};
