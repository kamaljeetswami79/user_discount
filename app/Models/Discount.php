<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'value',
        'stacking_priority',
        'global_usage_limit',
        'global_usage_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $now = Carbon::now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }

        if ($this->global_usage_limit !== null && $this->global_usage_count >= $this->global_usage_limit) {
            return false;
        }

        return true;
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_discounts')
            ->withPivot(['usage_limit', 'usage_count', 'assigned_at', 'revoked_at'])
            ->withTimestamps();
    }
}
