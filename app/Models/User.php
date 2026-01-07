<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Discount;
use App\Models\UserDiscount;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The discounts assigned to the user.
     */
    public function discounts()
    {
        return $this->belongsToMany(Discount::class, 'user_discounts')
            ->using(UserDiscount::class)
            ->withPivot(['usage_limit', 'usage_count', 'assigned_at', 'revoked_at'])
            ->withTimestamps();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
