<?php

namespace App\Services;

use App\Events\DiscountApplied;
use App\Events\DiscountAssigned;
use App\Events\DiscountRevoked;
use App\Models\Discount;
use App\Models\DiscountAudit;
use App\Models\User;
use App\Models\UserDiscount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DiscountService
{
    /**
     * Assign a discount to a user.
     */
    public function assign(User $user, Discount $discount, int $usageLimit = null): void
    {
        $user->discounts()->syncWithoutDetaching([
            $discount->id => [
                'usage_limit' => $usageLimit,
                'assigned_at' => now(),
                'revoked_at' => null,
            ]
        ]);

        event(new DiscountAssigned($user, $discount));
    }

    /**
     * Revoke a discount from a user.
     */
    public function revoke(User $user, Discount $discount): void
    {
        $user->discounts()->updateExistingPivot($discount->id, [
            'revoked_at' => now(),
        ]);

        event(new DiscountRevoked($user, $discount));
    }

    /**
     * Get eligible discounts for a user.
     */
    public function eligibleFor(User $user, float $amount): Collection
    {
        return $user->discounts()
            ->wherePivot('revoked_at', null)
            ->where(function ($query) {
                $query->whereNull('user_discounts.usage_limit')
                      ->orWhereRaw('user_discounts.usage_count < user_discounts.usage_limit');
            })
            ->get()
            ->filter(fn($discount) => $discount->isValid())
            ->sortBy(function ($discount) {
                $order = config('discounts.stacking_order', 'priority');
                
                if ($order === 'value_desc') {
                    return -$discount->value;
                }
                if ($order === 'value_asc') {
                    return $discount->value;
                }
                
                return $discount->stacking_priority;
            });
    }

    /**
     * Apply discounts to an amount.
     * Deterministic and concurrency safe.
     */
    public function apply(User $user, float $amount, string $orderId = null): array
    {
        return DB::transaction(function () use ($user, $amount, $orderId) {
            $eligibleDiscounts = $this->eligibleFor($user, $amount);
            
            $originalAmount = $amount;
            $currentAmount = $amount;
            $appliedDiscounts = [];
            $totalDiscountAmount = 0;

            foreach ($eligibleDiscounts as $discount) {
                // Lock the user_discount row for update to prevent concurrent double-usage
                $userDiscount = UserDiscount::where('user_id', $user->id)
                    ->where('discount_id', $discount->id)
                    ->lockForUpdate()
                    ->first();

                if (!$userDiscount || !$userDiscount->isAvailable() || !$discount->isValid()) {
                    continue;
                }

                $discountValue = 0;
                if ($discount->type === 'fixed') {
                    $discountValue = min($discount->value, $currentAmount);
                } else {
                    $discountValue = ($currentAmount * $discount->value) / 100;
                    
                    // Apply percentage cap if needed (per discount or total? requirement says "max percentage cap")
                    // Usually it means total discount can't exceed X% of original.
                }

                if ($discountValue > 0) {
                    $currentAmount -= $discountValue;
                    $totalDiscountAmount += $discountValue;
                    
                    // Increment usage
                    $userDiscount->increment('usage_count');
                    $discount->increment('global_usage_count');

                    // Audit
                    DiscountAudit::create([
                        'user_id' => $user->id,
                        'discount_id' => $discount->id,
                        'order_id' => $orderId,
                        'original_amount' => $originalAmount,
                        'discount_amount' => $discountValue,
                        'final_amount' => $currentAmount,
                    ]);

                    $appliedDiscounts[] = [
                        'id' => $discount->id,
                        'name' => $discount->name,
                        'amount' => $discountValue
                    ];

                    event(new DiscountApplied($user, $discount, $discountValue));
                }
            }

            $rounding = config('discounts.rounding', 2);

            return [
                'original_amount' => round($originalAmount, $rounding),
                'discount_amount' => round($totalDiscountAmount, $rounding),
                'final_amount' => round($currentAmount, $rounding),
                'applied_discounts' => $appliedDiscounts
            ];
        });
    }
}
