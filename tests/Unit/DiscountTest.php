<?php

namespace Tests\Unit;

use App\Models\Discount;
use App\Models\User;
use App\Services\DiscountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    private DiscountService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DiscountService();
    }

    /** @test */
    public function it_can_assign_and_apply_a_fixed_discount()
    {
        $user = User::factory()->create();
        $discount = Discount::create([
            'name' => '10 OFF',
            'type' => 'fixed',
            'value' => 10,
            'is_active' => true,
        ]);

        $this->service->assign($user, $discount);

        $result = $this->service->apply($user, 100);

        $this->assertEquals(10, $result['discount_amount']);
        $this->assertEquals(90, $result['final_amount']);
        $this->assertEquals(1, $user->discounts()->first()->pivot->usage_count);
    }

    /** @test */
    public function it_respects_usage_caps()
    {
        $user = User::factory()->create();
        $discount = Discount::create([
            'name' => '10 OFF',
            'type' => 'fixed',
            'value' => 10,
            'is_active' => true,
        ]);

        // Assign with limit 1
        $this->service->assign($user, $discount, 1);

        // First application
        $this->service->apply($user, 100);
        
        // Second application should not apply
        $result = $this->service->apply($user, 100);

        $this->assertEquals(0, $result['discount_amount']);
        $this->assertEquals(100, $result['final_amount']);
    }

    /** @test */
    public function it_excludes_expired_discounts()
    {
        $user = User::factory()->create();
        $discount = Discount::create([
            'name' => 'Expired',
            'type' => 'fixed',
            'value' => 10,
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $this->service->assign($user, $discount);

        $result = $this->service->apply($user, 100);

        $this->assertEquals(0, $result['discount_amount']);
    }

    /** @test */
    public function it_applies_discounts_deterministically_by_priority()
    {
        $user = User::factory()->create();
        
        // Higher priority (applied first)
        $d1 = Discount::create([
            'name' => 'Priority 1',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
            'stacking_priority' => 1,
        ]);

        // Lower priority
        $d2 = Discount::create([
            'name' => 'Priority 2',
            'type' => 'fixed',
            'value' => 10,
            'is_active' => true,
            'stacking_priority' => 2,
        ]);

        $this->service->assign($user, $d1);
        $this->service->assign($user, $d2);

        // 100 - 10% = 90. Then 90 - 10 = 80.
        $result = $this->service->apply($user, 100);

        $this->assertEquals(20, $result['discount_amount']);
        $this->assertEquals(80, $result['final_amount']);
    }
}
