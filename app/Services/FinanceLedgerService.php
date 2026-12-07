<?php

namespace App\Services;

use App\Models\FinancialLedgerEntry;
use App\Models\Payment;
use App\Models\Deposit;
use App\Models\Fine;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceLedgerService
{
    public function record(
        string $type, string $direction, float $amount, string $reference,
        ?int $userId = null, ?int $orderId = null, ?object $source = null,
        ?string $method = null, ?string $description = null, ?int $actorId = null,
        $occurredAt = null
    ): FinancialLedgerEntry {
        if (!in_array($direction, ['in', 'out'], true) || $amount <= 0 || !is_finite($amount)) {
            throw ValidationException::withMessages(['amount' => 'Giá trị bút toán không hợp lệ.']);
        }

        return DB::transaction(function () use ($type, $direction, $amount, $reference, $userId, $orderId, $source, $method, $description, $actorId, $occurredAt) {
            $existing = FinancialLedgerEntry::where('reference', $reference)->first();
            if ($existing) return $existing;
            return FinancialLedgerEntry::create([
                'user_id' => $userId,
                'order_id' => $orderId,
                'entry_type' => $type,
                'direction' => $direction,
                'amount' => round($amount, 2),
                'source_type' => $source ? class_basename($source) : null,
                'source_id' => $source->id ?? null,
                'reference' => $reference,
                'payment_method' => $method,
                'description' => $description,
                'created_by' => $actorId,
                'occurred_at' => $occurredAt ?? now(),
            ]);
        });
    }

    public function recordPayment(Payment $payment, ?int $actorId = null): FinancialLedgerEntry
    {
        $entryType = match ((string) $payment->payment_type) { 'deposit' => 'deposit_collection', 'rental' => 'rental_collection', 'late_fee' => 'late_fee_collection', default => 'payment_collection' };
        return $this->record(
            $entryType, 'in', (float) $payment->amount, 'PAYMENT-' . $payment->id,
            $payment->order?->user_id, $payment->order_id, $payment,
            $payment->payment_method, 'Thu tiền: ' . ($payment->payment_type ?? 'payment'),
            $actorId, $payment->paid_at ?? now()
        );
    }

    public function recordRefund(Refund $refund, ?int $actorId = null): FinancialLedgerEntry
    {
        $orderId = $refund->payment?->order_id ?? $refund->deposit?->order_id;
        return $this->record(
            'refund', 'out', (float) $refund->amount, 'REFUND-' . $refund->id,
            $refund->user_id, $orderId, $refund, $refund->payout_method,
            'Hoàn tiền #' . $refund->id . ($refund->reason ? ': ' . $refund->reason : ''),
            $actorId, $refund->processed_at ?? now()
        );
    }

    public function recordFineCollection(Fine $fine, float $amount, string $reference, string $method, ?int $actorId = null): FinancialLedgerEntry
    {
        return $this->record(
            'fine_collection', 'in', $amount, $reference, $fine->user_id, $fine->order_id,
            $fine, $method, 'Thu phí ' . $fine->type . ' cho khoản #' . $fine->id,
            $actorId, now()
        );
    }
}
