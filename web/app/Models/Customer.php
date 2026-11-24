<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    public $incrementing = false;

    protected $fillable = ['id', 'name', 'email', 'country'];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(CustomerMlProfile::class, 'customer_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(RetentionAction::class)->latest();
    }

    public function getLabelAttribute(): string
    {
        return $this->name ?: 'Pelanggan #'.$this->id;
    }
}
