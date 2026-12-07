<?php
namespace App\Services;
use Carbon\CarbonInterface;

class PricingService
{
    public function calculateLateFee(?CarbonInterface $dueDate, CarbonInterface $returnedAt, int $quantity): int
    {
        if (!$dueDate || $quantity < 1 || $returnedAt->copy()->startOfDay()->lessThanOrEqualTo($dueDate->copy()->startOfDay())) return 0;
        $lateDays=(int)$dueDate->copy()->startOfDay()->diffInDays($returnedAt->copy()->startOfDay());
        return $lateDays * max(0,(int)config('bookhub.late_fee_per_day_per_copy',5000)) * $quantity;
    }
    public function rentalFee(float $unitRate, int $quantity, CarbonInterface $from, CarbonInterface $to, int $minimumDays=1): int
    {
        if ($unitRate<0 || $quantity<1 || $to->lessThan($from)) throw new \InvalidArgumentException('Dữ liệu tính tiền thuê không hợp lệ.');
        $days=max($minimumDays,(int)$from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()));
        return (int)round($unitRate*$days*$quantity);
    }
    public function deposit(float $baseAmount, float $rate=1.0, float $minimum=0): int
    { return (int)max($minimum,round(max(0,$baseAmount)*max(0,$rate))); }
    public function damageFee(float $replacementValue, float $damageRate=1.0): int
    { return (int)round(max(0,$replacementValue)*min(1,max(0,$damageRate))); }
    public function refundableDeposit(float $deposit, float $deductions): int
    { return (int)max(0,round($deposit)-round(max(0,$deductions))); }
}
