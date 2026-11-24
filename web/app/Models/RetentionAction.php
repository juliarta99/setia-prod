<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetentionAction extends Model
{
    protected $fillable = ['customer_id', 'user_id', 'urgency_at_action', 'rfm_segment_code', 'channel', 'status', 'note', 'due_at', 'done_at'];

    protected $casts = ['due_at' => 'date', 'done_at' => 'datetime'];

    public const CHANNELS = ['email' => 'Email', 'telepon' => 'Telepon', 'whatsapp' => 'WhatsApp', 'voucher' => 'Voucher', 'lainnya' => 'Lainnya'];

    public const STATUSES = ['direncanakan' => 'Direncanakan', 'dihubungi' => 'Sudah dihubungi', 'berhasil' => 'Berhasil (belanja lagi)', 'tidak_respons' => 'Tidak merespons'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
