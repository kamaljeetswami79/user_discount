<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UserDiscount extends Pivot
{
    protected $table = 'user_discounts';

    protected $casts = [
        'assigned_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function isAvailable(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->usage_limit !== null && $this->usage_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }
}
