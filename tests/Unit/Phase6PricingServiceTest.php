<?php
namespace Tests\Unit;
use App\Services\PricingService;
use Carbon\Carbon;
use Tests\TestCase;
class Phase6PricingServiceTest extends TestCase {
 public function test_rental_fee_uses_days_and_quantity(): void { $this->assertSame(60000,app(PricingService::class)->rentalFee(10000,2,Carbon::parse('2026-12-01'),Carbon::parse('2026-12-04'))); }
 public function test_deposit_is_never_negative(): void { $this->assertSame(0,app(PricingService::class)->deposit(-100,1,0)); }
 public function test_refundable_deposit_subtracts_deductions_without_negative_balance(): void { $this->assertSame(0,app(PricingService::class)->refundableDeposit(100,150)); $this->assertSame(700,app(PricingService::class)->refundableDeposit(1000,300)); }
}
