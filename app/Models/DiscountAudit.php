<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscountAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'discount_id',
        'order_id',
        'original_amount',
        'discount_amount',
        'final_amount',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }
}
