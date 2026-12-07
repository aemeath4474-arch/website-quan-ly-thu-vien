@extends('layouts.admin')
@section('admin-content')
<div class="container-fluid py-3">
    <h1 class="h4 mb-3">Báo cáo và thống kê</h1>
    <form class="row g-2 mb-4"><div class="col-auto"><label class="form-label">Từ ngày</label><input class="form-control" type="date" name="from" value="{{ $from->format('Y-m-d') }}"></div><div class="col-auto"><label class="form-label">Đến ngày</label><input class="form-control" type="date" name="to" value="{{ $to->format('Y-m-d') }}"></div><div class="col-auto align-self-end"><button class="btn btn-primary">Lọc</button></div></form>
    <div class="row g-3 mb-4">
        @foreach([['Đơn phát sinh',$orderCount],['Đơn đang mượn',$activeOrders],['Tổng thanh toán',number_format($revenue).' đ'],['Đơn quá hạn',$overdue],['Vị trí tồn thấp',$lowStock]] as $metric)
        <div class="col-md"><div class="card h-100"><div class="card-body"><div class="text-muted small">{{ $metric[0] }}</div><div class="fs-4 fw-semibold">{{ $metric[1] }}</div></div></div></div>
        @endforeach
    </div>
    <div class="card"><div class="card-header">Xuất dữ liệu</div><div class="card-body d-flex flex-wrap gap-2">@foreach(['orders'=>'Đơn mượn','payments'=>'Thanh toán','inventory'=>'Tồn kho'] as $type=>$label)<a class="btn btn-outline-primary" href="{{ route('admin.reports.export',['type'=>$type]) }}">Xuất {{ $label }} CSV</a>@endforeach</div></div>
</div>
@endsection
