@extends('layouts.admin')
@section('title', 'Quản lý kho | Bookhub')
@section('admin-content')
<div class="mb-4">
    <span class="eyebrow">INVENTORY MANAGEMENT</span>
    <div class="d-flex flex-wrap justify-content-between align-items-center"><div class="d-flex flex-wrap justify-content-between align-items-center"><h1 class="admin-title">Quản lý kho sách</h1><a class="btn btn-outline-primary" href="{{ route('admin.inventory.documents.index') }}">Phiếu nhập · xuất · chuyển · kiểm kê</a></div><a class="btn btn-outline-primary" href="{{ route('admin.inventory.documents.index') }}">Phiếu nhập · xuất · chuyển · kiểm kê</a></div>
    <p class="text-muted mb-0">Theo dõi tồn sách theo vị trí và ghi nhận phiếu nhập, xuất kho. Số liệu được đồng bộ với tồn sách hiện có của Bookhub.</p>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Đầu sách</div><div class="fs-3 fw-bold">{{ number_format($stats['books']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Tổng bản sách</div><div class="fs-3 fw-bold">{{ number_format($stats['copies']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Có thể cho mượn</div><div class="fs-3 fw-bold">{{ number_format($stats['available']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 p-3 h-100"><div class="small text-muted">Vị trí kho hoạt động</div><div class="fs-3 fw-bold">{{ number_format($stats['locations']) }}</div></div></div>
</div>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Thêm vị trí kho</h2>
        <form method="POST" action="{{ route('admin.inventory.locations.store') }}" class="row g-2">
            @csrf
            <div class="col-md-2"><input name="code" maxlength="30" class="form-control" placeholder="Mã kho" required></div>
            <div class="col-md-3"><input name="name" maxlength="150" class="form-control" placeholder="Tên vị trí kho" required></div>
            <div class="col-md-5"><input name="description" maxlength="500" class="form-control" placeholder="Mô tả (không bắt buộc)"></div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Thêm vị trí</button></div>
        </form>
    </div>
</div>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Ghi nhận nhập / xuất kho</h2>
        <form method="POST" action="{{ route('admin.inventory.store') }}" class="row g-3">
            @csrf
            <div class="col-md-3"><label class="form-label">Vị trí kho</label><select name="inventory_location_id" class="form-select" required><option value="">Chọn kho</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(old('inventory_location_id')==$location->id)>{{ $location->name }} ({{ $location->code }})</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Sách</label><select name="book_id" class="form-select" required><option value="">Chọn sách</option>@foreach($books as $book)<option value="{{ $book->id }}" @selected(old('book_id')==$book->id)>{{ $book->title }} — {{ $book->isbn }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Loại giao dịch</label><select name="type" class="form-select" required><option value="receipt" @selected(old('type')==='receipt')>Nhập kho</option><option value="issue" @selected(old('type')==='issue')>Xuất kho</option></select></div>
            <div class="col-md-3"><label class="form-label">Số lượng</label><input type="number" name="quantity" min="1" max="100000" value="{{ old('quantity', 1) }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Mã chứng từ tham chiếu</label><input name="reference" maxlength="100" value="{{ old('reference') }}" class="form-control" placeholder="Ví dụ: PNK-001"></div>
            <div class="col-md-6"><label class="form-label">Ghi chú</label><input name="note" maxlength="1000" value="{{ old('note') }}" class="form-control" placeholder="Lý do nhập / xuất kho"></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary rounded-pill w-100">Ghi nhận</button></div>
        </form>
        <div class="small text-muted mt-3">Lưu ý: Xuất kho chỉ thực hiện được với số lượng đang có thể cho mượn; không xuất sách đang được độc giả mượn.</div>
    </div>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="h5 fw-bold mb-0">Lịch sử giao dịch kho</h2></div>
<form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Mã giao dịch, tên sách, ISBN..."></div><div class="col-md-3"><select name="location_id" class="form-select"><option value="">Tất cả vị trí</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(request('location_id')==$location->id)>{{ $location->name }}</option>@endforeach</select></div><div class="col-md-2"><select name="type" class="form-select"><option value="">Tất cả giao dịch</option><option value="receipt" @selected(request('type')==='receipt')>Nhập kho</option><option value="issue" @selected(request('type')==='issue')>Xuất kho</option></select></div><div class="col-md-2 d-grid"><button class="btn btn-outline-dark">Lọc</button></div></form>
<div class="card border-0 shadow-sm rounded-4"><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Mã giao dịch</th><th>Thời gian</th><th>Sách</th><th>Vị trí</th><th>Loại</th><th class="text-end">SL</th><th class="text-end">Trước → Sau</th><th>Người thực hiện</th></tr></thead><tbody>
@forelse($transactions as $transaction)<tr><td class="fw-semibold">{{ $transaction->transaction_code }}</td><td class="text-nowrap">{{ $transaction->created_at->format('d/m/Y H:i') }}</td><td>{{ $transaction->book?->title }}<small class="d-block text-muted">{{ $transaction->book?->isbn }}</small></td><td>{{ $transaction->location?->name }}</td><td><span class="badge {{ $transaction->type==='receipt'?'text-bg-success':'text-bg-warning' }}">{{ $transaction->type==='receipt'?'Nhập kho':'Xuất kho' }}</span></td><td class="text-end">{{ number_format($transaction->quantity) }}</td><td class="text-end">{{ number_format($transaction->quantity_before) }} → {{ number_format($transaction->quantity_after) }}</td><td>{{ $transaction->creator?->name }}</td></tr>
@empty<tr><td colspan="8" class="text-center py-5 text-muted">Chưa có giao dịch kho.</td></tr>@endforelse
</tbody></table></div><div class="p-3">{{ $transactions->links() }}</div></div>
@endsection
