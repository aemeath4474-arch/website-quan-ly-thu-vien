<?php

namespace Tests\Unit;

use App\Services\PricingService;
use Carbon\Carbon;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    public function test_late_fee_uses_configured_daily_rate_and_quantity(): void
    {
        config(['bookhub.late_fee_per_day_per_copy' => 5000]);
        $fee = app(PricingService::class)->calculateLateFee(
            Carbon::parse('2026-12-01'), Carbon::parse('2026-12-04'), 2
        );
        $this->assertSame(30000, $fee);
    }

    public function test_no_late_fee_when_returned_on_due_date(): void
    {
        $fee = app(PricingService::class)->calculateLateFee(
            Carbon::parse('2026-12-03'), Carbon::parse('2026-12-03'), 1
        );
        $this->assertSame(0, $fee);
    }
}
