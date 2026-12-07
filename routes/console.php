<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookhub:remind-due', function () {
    $summary = app(\App\Services\DueReminderService::class)->run();
    $this->info('Thông báo mới: '.$summary['created'].', sách chuyển quá hạn: '.$summary['overdue']);
})->purpose('Gửi thông báo sắp đến hạn/quá hạn cho người mượn sách');

Schedule::command('bookhub:remind-due')->dailyAt('08:00')->withoutOverlapping();

Artisan::command('bookhub:expire-reservations', function () {
    $count = app(\App\Services\ReservationService::class)->expireReady();
    $this->info('Yêu cầu đặt trước hết hạn: '.$count);
})->purpose('Giải phóng sách giữ chỗ đã hết hạn');

Schedule::command('bookhub:expire-reservations')->hourly()->withoutOverlapping();

Artisan::command('bookhub:finance:backfill-ledger', function () {
    $ledger = app(\App\Services\FinanceLedgerService::class);
    $payments = 0;
    \App\Models\Payment::with('order')->where('status', 'completed')
        ->where(function ($query) { $query->whereNull('transaction_code')->orWhere('transaction_code', 'not like', 'FINE-%'); })
        ->orderBy('id')->chunk(300, function ($rows) use ($ledger, &$payments) {
            foreach ($rows as $payment) { $ledger->recordPayment($payment); $payments++; }
        });
    $refunds = 0;
    \App\Models\Refund::with(['payment.order', 'deposit'])->where('status', 'completed')
        ->orderBy('id')->chunk(300, function ($rows) use ($ledger, &$refunds) {
            foreach ($rows as $refund) { $ledger->recordRefund($refund); $refunds++; }
        });
    $this->info("Đã rà soát {$payments} khoản thanh toán và {$refunds} khoản hoàn tiền. Bút toán trùng tham chiếu được bỏ qua.");
})->purpose('Đối chiếu và bổ sung sổ tài chính từ thanh toán/hoàn tiền hoàn tất trước P8');
