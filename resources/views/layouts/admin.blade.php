@extends('layouts.app')
@push('styles')<link href="{{ asset('css/admin.css').'?v=7' }}" rel="stylesheet">@endpush
@section('content')
<div class="container-fluid px-lg-4 py-4 admin-layout">
    <div class="row g-4">
        <aside class="col-12 col-lg-3 col-xl-2"><nav class="admin-sidebar" aria-label="Menu quản trị">
            <div class="small text-uppercase fw-bold text-muted mb-3">Quản lý Bookhub</div>
            @if(auth()->user()?->hasPermission('reports.view'))
            <a class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}"><span>▦</span> Tổng quan</a>
            @endif
            @if(auth()->user()?->hasPermission('books.manage'))
            <a class="{{ request()->routeIs('admin.books.*')?'active':'' }}" href="{{ route('admin.books.index') }}"><span>▤</span> Quản lý sách</a>
            @endif
            @if(auth()->user()?->hasPermission('books.manage'))
            <a class="{{ request()->routeIs('admin.categories.*')?'active':'' }}" href="{{ route('admin.categories.index') }}"><span>▧</span> Thể loại</a>
            @endif
            @if(auth()->user()?->hasPermission('books.manage'))
            <a class="{{ request()->routeIs('admin.authors.*')?'active':'' }}" href="{{ route('admin.authors.index') }}"><span>✎</span> Tác giả</a>
            @endif
            @if(auth()->user()?->hasPermission('inventory.manage'))
            <a class="{{ request()->routeIs('admin.inventory.*')?'active':'' }}" href="{{ route('admin.inventory.index') }}"><span>▦</span> Quản lý kho @if(($adminPendingCounts['inventory'] ?? 0) > 0)<span class="admin-pending-badge" title="{{ $adminPendingCounts['inventory'] }} việc chờ xử lý">{{ $adminPendingCounts['inventory'] }}</span>@endif</a>
            @endif
            @if(auth()->user()?->hasPermission('inventory.manage'))
            <a class="{{ request()->routeIs('admin.inventory.advanced*')?'active':'' }}" href="{{ route('admin.inventory.advanced') }}"><span>▤</span> Kho nâng cao @if(($adminPendingCounts['procurement'] ?? 0) > 0)<span class="admin-pending-badge" title="{{ $adminPendingCounts['procurement'] }} đơn mua hàng cần xử lý">{{ $adminPendingCounts['procurement'] }}</span>@endif</a>
            @endif
            @if(auth()->user()?->hasPermission('orders.manage'))
            <a class="{{ request()->routeIs('admin.reservations.*')?'active':'' }}" href="{{ route('admin.reservations.index') }}"><span>◷</span> Đặt trước sách @if(($adminPendingCounts['reservations'] ?? 0) > 0)<span class="admin-pending-badge" title="{{ $adminPendingCounts['reservations'] }} yêu cầu chờ xử lý">{{ $adminPendingCounts['reservations'] }}</span>@endif</a>
            @endif
            @if(auth()->user()?->hasPermission('orders.manage'))
            <a class="{{ request()->routeIs('admin.orders.*')?'active':'' }}" href="{{ route('admin.orders.index') }}"><span>▣</span> Đơn mượn / thuê @if(($adminPendingCounts['orders'] ?? 0) > 0)<span class="admin-pending-badge" title="{{ $adminPendingCounts['orders'] }} đơn chờ xử lý">{{ $adminPendingCounts['orders'] }}</span>@endif</a>
            @endif
            @if(auth()->user()?->hasPermission('shipping.manage'))
            <a class="{{ request()->routeIs('admin.shipping.*')?'active':'' }}" href="{{ route('admin.shipping.index') }}"><span>⇢</span> Giao nhận @if(($adminPendingCounts['shipping'] ?? 0) > 0)<span class="admin-pending-badge" title="{{ $adminPendingCounts['shipping'] }} đơn đang giao">{{ $adminPendingCounts['shipping'] }}</span>@endif</a>
            @endif
            @if(auth()->user()?->hasPermission('finance.manage'))
            <a class="{{ request()->routeIs('admin.payments.*')?'active':'' }}" href="{{ route('admin.payments.index') }}"><span>₫</span> Thanh toán / phí phạt @if(($adminPendingCounts['payments'] ?? 0) > 0)<span class="admin-pending-badge" title="{{ $adminPendingCounts['payments'] }} khoản chờ xác nhận">{{ $adminPendingCounts['payments'] }}</span>@endif</a>
            @endif
            @if(auth()->user()?->hasPermission('users.manage'))
            <a class="{{ request()->routeIs('admin.users.*')?'active':'' }}" href="{{ route('admin.users.index') }}"><span>♙</span> Quản lý người dùng</a>
            @endif

            @if(auth()->user()?->hasPermission('readers.manage'))
            <a class="{{ request()->routeIs('admin.readers.*')?'active':'' }}" href="{{ route('admin.readers.index') }}"><span>♧</span> Hồ sơ độc giả</a>
            @endif
            @if(auth()->user()?->hasPermission('finance.manage'))
            <a class="{{ request()->routeIs('admin.finance.*')?'active':'' }}" href="{{ route('admin.finance.index') }}"><span>₫</span> Tài chính nâng cao @if(($adminPendingCounts['refunds'] ?? 0) > 0)<span class="admin-pending-badge" title="{{ $adminPendingCounts['refunds'] }} yêu cầu hoàn tiền">{{ $adminPendingCounts['refunds'] }}</span>@endif</a>
            @endif
            @if(auth()->user()?->hasPermission('reports.view'))
            <a class="{{ request()->routeIs('admin.reports.*')?'active':'' }}" href="{{ route('admin.reports.index') }}"><span>▥</span> Báo cáo</a>
            @endif
            @if(auth()->user()?->hasPermission('roles.manage'))
            <a class="{{ request()->routeIs('admin.roles.*')?'active':'' }}" href="{{ route('admin.roles.index') }}"><span>♙</span> Vai trò / phân quyền</a>
            @endif
            @if(auth()->user()?->hasPermission('audit.view'))
            <a class="{{ request()->routeIs('admin.audit.*')?'active':'' }}" href="{{ route('admin.audit.index') }}"><span>≡</span> Nhật ký kiểm toán</a>
            @endif
            @if(auth()->user()?->hasPermission('users.manage'))
            <a class="{{ request()->routeIs('admin.api-tokens.*')?'active':'' }}" href="{{ route('admin.api-tokens.index') }}"><span>⌘</span> API tokens</a>
            @endif
            @if(auth()->user()?->hasPermission('books.manage'))
            <a class="{{ request()->routeIs('admin.reviews.*')?'active':'' }}" href="{{ route('admin.reviews.index') }}"><span>★</span> Đánh giá sách</a>
            @endif
            <div class="admin-sidebar-divider"></div>
            <a href="{{ route('home') }}"><span>↗</span> Xem website</a>
        </nav></aside>
        <section class="col-12 col-lg-9 col-xl-10 admin-main">
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @yield('admin-content')
        </section>
    </div>
</div>
@endsection
