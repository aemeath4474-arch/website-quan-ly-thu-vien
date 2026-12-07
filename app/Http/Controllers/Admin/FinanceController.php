<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BorrowOrder;
use App\Models\Deposit;
use App\Models\Fine;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\FinancialLedgerEntry;
use App\Services\AuditService;
use App\Services\FinanceLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class FinanceController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->date('from') ?? now()->subDays(29)->startOfDay();
        $to = $request->date('to') ?? now()->endOfDay();
        $ledger = FinancialLedgerEntry::with(['user', 'order'])
            ->whereBetween('occurred_at', [$from, $to])->latest('occurred_at')->paginate(20)->withQueryString();
        $summary = [
            'income' => FinancialLedgerEntry::whereBetween('occurred_at', [$from, $to])->where('direction', 'in')->sum('amount'),
            'outcome' => FinancialLedgerEntry::whereBetween('occurred_at', [$from, $to])->where('direction', 'out')->sum('amount'),
            'pending_deposits' => Deposit::where('status', 'pending')->sum('amount'),
            'deposit_balance' => Deposit::whereIn('status', ['paid', 'partially_refunded'])->sum(DB::raw('amount - refunded_amount')),
            'unpaid_fines' => Fine::whereIn('status', ['unpaid', 'partial'])->sum(DB::raw('amount - paid_amount')),
            'pending_refunds' => Refund::whereIn('status', ['pending', 'approved'])->sum('amount'),
        ];
        return view('admin.finance.index', [
            'fines' => Fine::with(['user', 'order'])->latest()->paginate(15, ['*'], 'fines_page'),
            'deposits' => Deposit::with(['user', 'order'])->latest()->limit(30)->get(),
            'refunds' => Refund::with(['user', 'payment', 'deposit'])->latest()->limit(30)->get(),
            'orders' => BorrowOrder::with('user')->latest()->limit(100)->get(),
            'payments' => Payment::with('order.user')->where('status', 'completed')->where('payment_type', '!=', 'deposit')->where(function ($q) { $q->whereNull('transaction_code')->orWhere('transaction_code', 'not like', 'FINE-%'); })->latest()->limit(100)->get(),
            'ledger' => $ledger, 'summary' => $summary, 'from' => $from, 'to' => $to,
        ]);
    }

    public function createFine(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:borrow_orders,id'],
            'order_item_id' => ['nullable', 'integer', 'exists:borrow_order_items,id'],
            'type' => ['required', Rule::in(['late', 'damage', 'lost', 'other'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
        ]);
        $order = BorrowOrder::findOrFail($data['order_id']);
        if (!empty($data['order_item_id']) && (int) \App\Models\BorrowOrderItem::whereKey($data['order_item_id'])->value('order_id') !== (int) $order->id) {
            return back()->withErrors(['order_item_id' => 'Cuốn sách không thuộc đơn mượn đã chọn.'])->withInput();
        }
        $fine = Fine::create($data + ['user_id' => $order->user_id, 'created_by' => $request->user()->id]);
        $audit->record('finance.fine.created', $fine, null, ['amount' => $fine->amount, 'type' => $fine->type], $request->user()->id);
        return back()->with('success', 'Đã ghi nhận khoản phí/bồi thường cho độc giả của đơn mượn.');
    }

    public function collectFine(Request $request, Fine $fine, FinanceLedgerService $ledger, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer'])],
        ]);
        try {
            DB::transaction(function () use ($request, $fine, $data, $ledger, $audit) {
                $locked = Fine::whereKey($fine->id)->lockForUpdate()->firstOrFail();
                $paidBefore = (float) $locked->paid_amount;
                $outstanding = round((float) $locked->amount - $paidBefore, 2);
                $amount = round((float) $data['amount'], 2);
                if ($amount > $outstanding || $outstanding <= 0) throw new \RuntimeException('Số tiền thu vượt quá khoản phí còn phải thu.');
                $payment = Payment::create([
                    'order_id' => $locked->order_id, 'amount' => $amount,
                    'payment_type' => $locked->type === 'late' ? 'late_fee' : 'other',
                    'payment_method' => $data['payment_method'], 'status' => 'completed',
                    'transaction_code' => 'FINE-' . $locked->id . '-' . Str::upper(Str::random(8)), 'paid_at' => now(),
                ]);
                $paid = round((float) $locked->paid_amount + $amount, 2);
                $locked->update(['paid_amount' => $paid, 'status' => $paid >= (float) $locked->amount ? 'paid' : 'partial']);
                $ledger->recordFineCollection($locked, $amount, 'FINE-COLLECT-' . $payment->id, $data['payment_method'], $request->user()->id);
                $audit->record('finance.fine.collected', $locked, ['paid_amount' => $paidBefore], ['paid_amount' => $paid, 'payment_id' => $payment->id], $request->user()->id);
            });
        } catch (\RuntimeException $e) { return back()->withErrors(['fine' => $e->getMessage()]); }
        return back()->with('success', 'Đã ghi nhận khoản thu. Công nợ được cập nhật theo số tiền thực nhận.');
    }

    // Backward-compatible endpoint retained for older admin bookmarks/forms.
    public function settleFine(Request $request, Fine $fine, FinanceLedgerService $ledger, AuditService $audit): RedirectResponse
    {
        $remaining = round((float) $fine->amount - (float) $fine->paid_amount, 2);
        if ($remaining <= 0) return back()->with('success', 'Khoản phí đã được thanh toán đủ.');
        $request->merge(['amount' => $remaining, 'payment_method' => 'cash']);
        return $this->collectFine($request, $fine, $ledger, $audit);
    }

    public function createDeposit(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate(['order_id' => ['required', 'integer', 'exists:borrow_orders,id'], 'amount' => ['required', 'numeric', 'gt:0', 'max:100000000']]);
        $order = BorrowOrder::findOrFail($data['order_id']);
        if (in_array($order->status, ['rejected', 'cancelled'], true)) return back()->withErrors(['order_id' => 'Không tạo cọc cho đơn đã từ chối hoặc hủy.']);
        $deposit = DB::transaction(function () use ($data, $order, $request) {
            $lockedOrder = BorrowOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $deposit = Deposit::create(['order_id' => $lockedOrder->id, 'user_id' => $lockedOrder->user_id, 'amount' => round((float) $data['amount'], 2), 'status' => 'pending']);
            $payment = Payment::create([
                'order_id' => $lockedOrder->id, 'amount' => $deposit->amount, 'payment_type' => 'deposit',
                'payment_method' => 'bank_transfer', 'status' => 'pending',
                'transaction_code' => 'DEP-' . $deposit->id, 'transfer_reference' => 'BH-DEP-' . $deposit->id,
            ]);
            $deposit->update(['payment_reference' => (string) $payment->id]);
            return $deposit;
        });
        $audit->record('finance.deposit.created', $deposit, null, ['amount' => $deposit->amount, 'order_id' => $order->id], $request->user()->id);
        return back()->with('success', 'Đã tạo khoản đặt cọc và khoản thanh toán chờ đối soát.');
    }

    public function requestRefund(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'payment_id' => ['nullable', 'integer', 'exists:payments,id', 'required_without:deposit_id'],
            'deposit_id' => ['nullable', 'integer', 'exists:deposits,id', 'required_without:payment_id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        try {
            $refund = DB::transaction(function () use ($data, $request) {
                if (!empty($data['payment_id'])) {
                    $source = Payment::whereKey($data['payment_id'])->lockForUpdate()->firstOrFail();
                    if ($source->status !== 'completed') throw new \RuntimeException('Chỉ hoàn khoản thanh toán đã hoàn tất.');
                    if ($source->payment_type === 'deposit') throw new \RuntimeException('Khoản thanh toán này là tiền cọc; hãy tạo yêu cầu hoàn từ mục Tiền cọc để tránh ghi nhận trùng.');
                    if (str_starts_with((string) $source->transaction_code, 'FINE-')) throw new \RuntimeException('Khoản thu phí/bồi thường phải được đối soát và điều chỉnh tại hồ sơ phí, không hoàn từ màn hình thanh toán chung.');
                    $already = Refund::where('payment_id', $source->id)->whereIn('status', ['pending', 'approved'])->sum('amount');
                    $available = round((float) $source->amount - (float) $source->refunded_amount - (float) $already, 2);
                    $owner = $source->order?->user_id;
                    $payload = ['payment_id' => $source->id];
                } else {
                    $source = Deposit::whereKey($data['deposit_id'])->lockForUpdate()->firstOrFail();
                    if (!in_array($source->status, ['paid', 'partially_refunded'], true)) throw new \RuntimeException('Chỉ hoàn khoản đặt cọc đã được xác nhận thanh toán.');
                    $already = Refund::where('deposit_id', $source->id)->whereIn('status', ['pending', 'approved'])->sum('amount');
                    $available = round((float) $source->amount - (float) $source->refunded_amount - (float) $already, 2);
                    $owner = $source->user_id;
                    $payload = ['deposit_id' => $source->id];
                }
                $amount = round((float) $data['amount'], 2);
                if ($amount > $available || $available <= 0) throw new \RuntimeException('Số tiền yêu cầu vượt quá số dư có thể hoàn.');
                return Refund::create($payload + ['user_id' => $owner, 'amount' => $amount, 'reason' => $data['reason'], 'status' => 'pending']);
            });
        } catch (\RuntimeException $e) { return back()->withErrors(['refund' => $e->getMessage()])->withInput(); }
        $audit->record('finance.refund.requested', $refund, null, ['amount' => $refund->amount], $request->user()->id);
        return back()->with('success', 'Đã tạo yêu cầu hoàn tiền chờ duyệt.');
    }

    public function processRefund(Request $request, Refund $refund, AuditService $audit): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'processing_note' => ['nullable', 'string', 'max:2000']]);
        try {
            DB::transaction(function () use ($request, $refund, $data, $audit) {
                $locked = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'pending') throw new \RuntimeException('Yêu cầu hoàn tiền không còn ở trạng thái chờ duyệt.');
                $locked->update(['status' => $data['status'], 'processed_by' => $request->user()->id, 'processed_at' => now(), 'processing_note' => $data['processing_note'] ?? null]);
                $audit->record('finance.refund.reviewed', $locked, ['status' => 'pending'], ['status' => $data['status']], $request->user()->id);
            });
        } catch (\RuntimeException $e) { return back()->withErrors(['refund' => $e->getMessage()]); }
        return back()->with('success', $data['status'] === 'approved' ? 'Đã duyệt. Cần thực hiện chuyển tiền và xác nhận hoàn tất ở bước tiếp theo.' : 'Đã từ chối yêu cầu hoàn tiền.');
    }

    public function completeRefund(Request $request, Refund $refund, FinanceLedgerService $ledger, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'provider_reference' => ['required', 'string', 'min:3', 'max:120'],
            'payout_method' => ['required', Rule::in(['bank_transfer', 'cash'])],
            'processing_note' => ['nullable', 'string', 'max:2000'],
        ]);
        try {
            DB::transaction(function () use ($request, $refund, $data, $ledger, $audit) {
                $locked = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'approved') throw new \RuntimeException('Chỉ hoàn tất yêu cầu đã được duyệt.');
                if ($locked->payment_id) {
                    $source = Payment::whereKey($locked->payment_id)->lockForUpdate()->firstOrFail();
                    $newRefunded = round((float) $source->refunded_amount + (float) $locked->amount, 2);
                    if ($newRefunded > (float) $source->amount) throw new \RuntimeException('Tổng hoàn vượt số tiền đã thu.');
                    $source->update(['refunded_amount' => $newRefunded]);
                } else {
                    $source = Deposit::whereKey($locked->deposit_id)->lockForUpdate()->firstOrFail();
                    $newRefunded = round((float) $source->refunded_amount + (float) $locked->amount, 2);
                    if ($newRefunded > (float) $source->amount) throw new \RuntimeException('Tổng hoàn cọc vượt số tiền đã thu.');
                    $source->update([
                        'refunded_amount' => $newRefunded,
                        'status' => $newRefunded >= (float) $source->amount ? 'refunded' : 'partially_refunded',
                        'refunded_at' => $newRefunded >= (float) $source->amount ? now() : null,
                    ]);
                    if ($source->payment_reference) {
                        $depositPayment = Payment::whereKey((int) $source->payment_reference)->lockForUpdate()->first();
                        if ($depositPayment) {
                            $depositPayment->update(['refunded_amount' => round((float) $depositPayment->refunded_amount + (float) $locked->amount, 2)]);
                        }
                    }
                }
                $locked->update([
                    'status' => 'completed', 'provider_reference' => $data['provider_reference'],
                    'payout_method' => $data['payout_method'], 'processing_note' => $data['processing_note'] ?? null,
                    'processed_by' => $request->user()->id, 'processed_at' => now(),
                ]);
                $ledger->recordRefund($locked, $request->user()->id);
                $audit->record('finance.refund.completed', $locked, ['status' => 'approved'], ['status' => 'completed', 'provider_reference' => $data['provider_reference']], $request->user()->id);
            });
        } catch (\RuntimeException $e) { return back()->withErrors(['refund' => $e->getMessage()]); }
        return back()->with('success', 'Đã ghi nhận hoàn tiền thực tế, cập nhật số đã hoàn và sổ tài chính.');
    }
    public function exportLedger(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        $name = 'bookhub-ledger-' . now()->format('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Thoi diem', 'Ma but toan', 'Loai', 'Thu/Chi', 'So tien', 'Doc gia', 'Ma don', 'Phuong thuc', 'Dien giai']);
            \App\Models\FinancialLedgerEntry::with(['user', 'order'])
                ->whereBetween('occurred_at', [$from . ' 00:00:00', $to . ' 23:59:59'])
                ->orderBy('occurred_at')->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $row) fputcsv($out, [
                        $row->occurred_at?->format('Y-m-d H:i:s'), $row->reference, $row->entry_type,
                        $row->direction === 'in' ? 'Thu' : 'Chi', $row->amount,
                        $row->user?->name, $row->order?->order_code, $row->payment_method, $row->description,
                    ]);
                });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

}
