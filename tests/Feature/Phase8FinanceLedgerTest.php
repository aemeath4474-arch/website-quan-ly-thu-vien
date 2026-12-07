<?php

namespace Tests\Feature;

use App\Models\FinancialLedgerEntry;
use App\Models\User;
use App\Services\FinanceLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase8FinanceLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_ledger_reference_is_idempotent(): void
    {
        $user = User::create([
            'name' => 'Độc giả thử nghiệm', 'email' => 'reader-p8@example.test',
            'password' => 'password', 'role' => 'user', 'status' => 'active',
        ]);
        $service = app(FinanceLedgerService::class);
        $first = $service->record('payment', 'in', 125000, 'P8-TEST-001', $user->id, null, null, 'cash', 'Thu thử nghiệm');
        $second = $service->record('payment', 'in', 125000, 'P8-TEST-001', $user->id, null, null, 'cash', 'Thu thử nghiệm');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, FinancialLedgerEntry::where('reference', 'P8-TEST-001')->count());
    }

    public function test_financial_ledger_rejects_zero_or_negative_amount(): void
    {
        $this->expectException(ValidationException::class);
        app(FinanceLedgerService::class)->record('payment', 'in', 0, 'P8-INVALID-001');
    }

    public function test_financial_ledger_rejects_unknown_direction(): void
    {
        $this->expectException(ValidationException::class);
        app(FinanceLedgerService::class)->record('payment', 'sideways', 100, 'P8-INVALID-002');
    }
}
