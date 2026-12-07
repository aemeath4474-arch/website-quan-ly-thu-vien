@extends('layouts.app')
@section('title', $book->title.' | Bookhub')
@section('content')
<div class="container section-space">
    <div class="mb-4 small text-muted"><a href="{{ route('home') }}">Trang chủ</a> / <a href="{{ route('books.index') }}">Sách</a> / {{ $book->title }}</div>
    <div class="row g-5">
        <div class="col-md-4"><div class="detail-cover">@if($book->cover_image)<img src="{{ asset('storage/'.$book->cover_image) }}" alt="{{ $book->title }}">@else<div class="cover-placeholder"><span>BOOKHUB</span><strong>{{ $book->title }}</strong><small>{{ $book->authors->pluck('name')->join(', ') }}</small></div>@endif</div></div>
        <div class="col-md-8">
            <span class="eyebrow">{{ $book->category?->name }}</span><h1 class="detail-title">{{ $book->title }}</h1><p class="lead text-muted">{{ $book->authors->pluck('name')->join(', ') }}</p>
            <div class="d-flex flex-wrap gap-4 my-4"><div><small class="text-muted d-block">Giá bìa</small><strong>{{ number_format($book->price,0,',','.') }}đ</strong></div><div><small class="text-muted d-block">Giá thuê</small><strong class="text-primary fs-5">{{ number_format($book->rental_price,0,',','.') }}đ</strong></div><div><small class="text-muted d-block">Tình trạng</small><strong>{{ $book->available_copies > 0 ? 'Còn '.$book->available_copies.' cuốn' : 'Tạm hết' }}</strong></div><div><small class="text-muted d-block">Đánh giá</small><strong class="text-warning">★ {{ number_format((float)($book->reviews_avg_rating ?? 0),1) }}/5</strong> <small class="text-muted">({{ $book->reviews->count() }})</small></div></div>
            <div class="detail-actions">
                @auth<form method="POST" action="{{ route('favorites.toggle',$book) }}">@csrf<button class="btn btn-outline-dark rounded-pill px-4">♡ Yêu thích</button></form>@else<a class="btn btn-outline-dark rounded-pill px-4" href="{{ route('login') }}">♡ Đăng nhập để lưu</a>@endauth
                <a class="btn btn-primary rounded-pill px-4" href="#order-form">Mượn / thuê sách</a>
            </div>
            @auth
            <div class="card border-0 bg-light rounded-4 mt-3"><div class="card-body"><h5 class="h6 fw-bold">Thêm vào giỏ đặt mượn</h5><p class="small text-muted">Có thể đặt nhiều đầu sách với ngày nhận/trả riêng cho từng sách.</p><form method="POST" action="{{ route('reservation-cart.add',$book) }}" class="row g-2 align-items-end">@csrf
                <div class="col-6 col-md-2"><label class="form-label small">Hình thức</label><select class="form-select" name="transaction_type"><option value="borrow">Mượn</option><option value="rent">Thuê</option></select></div><div class="col-6 col-md-2"><label class="form-label small">Số lượng</label><input class="form-control" type="number" name="quantity" min="1" max="2" value="1" required></div>
                <div class="col-4 col-md-3"><label class="form-label small">Ngày nhận</label><input class="form-control" type="date" name="pickup_date" min="{{ now()->toDateString() }}" value="{{ now()->addDay()->toDateString() }}" required></div>
                <div class="col-4 col-md-3"><label class="form-label small">Ngày trả</label><input class="form-control" type="date" name="due_date" min="{{ now()->addDays(2)->toDateString() }}" value="{{ now()->addDays(15)->toDateString() }}" required></div>
                <div class="col-6 col-md-2"><label class="form-label small">Giờ nhận</label><input class="form-control" type="time" name="pickup_time"></div>
                <div class="col-6 col-md-2"><button class="btn btn-outline-primary w-100">Thêm vào giỏ</button></div>
            </form><a class="small d-inline-block mt-2" href="{{ route('reservation-cart.index') }}">Xem giỏ đặt mượn</a></div></div>
            @else<a class="btn btn-outline-primary mt-3" href="{{ route('login') }}">Đăng nhập để đặt mượn nhiều sách</a>@endauth
            @include('user.books._order-form')
            @if($book->available_copies < 1)
                @auth
                <div class="card border-0 bg-light rounded-4 mt-3"><div class="card-body"><h5 class="h6 fw-bold">Đặt trước khi sách có sẵn</h5><p class="small text-muted">Bạn sẽ được xếp hàng theo thời điểm đăng ký. Nhân viên sẽ thông báo khi sách sẵn sàng.</p><form method="POST" action="{{ route('reservations.store',$book) }}" class="d-flex flex-wrap gap-2 align-items-end">@csrf<div><label class="form-label small">Số lượng</label><input class="form-control" type="number" name="quantity" min="1" max="5" value="1" required></div><div class="flex-grow-1"><label class="form-label small">Ghi chú</label><input class="form-control" name="note" maxlength="500" placeholder="Ghi chú (không bắt buộc)"></div><button class="btn btn-primary">Đặt trước</button></form></div></div>
                @else<a href="{{ route('login') }}" class="btn btn-outline-primary mt-3">Đăng nhập để đặt trước</a>@endauth
            @endif
            @if($book->available_copies < 1)
                @auth
                <div class="card border-0 bg-light rounded-4 mt-3"><div class="card-body"><h5 class="h6 fw-bold">Đặt trước khi sách có sẵn</h5><p class="small text-muted">Bạn sẽ được xếp hàng theo thời điểm đăng ký. Nhân viên sẽ thông báo khi sách sẵn sàng.</p><form method="POST" action="{{ route('reservations.store',$book) }}" class="d-flex flex-wrap gap-2 align-items-end">@csrf<div><label class="form-label small">Số lượng</label><input class="form-control" type="number" name="quantity" min="1" max="5" value="1" required></div><div class="flex-grow-1"><label class="form-label small">Ghi chú</label><input class="form-control" name="note" maxlength="500" placeholder="Ghi chú (không bắt buộc)"></div><button class="btn btn-primary">Đặt trước</button></form></div></div>
                @else<a href="{{ route('login') }}" class="btn btn-outline-primary mt-3">Đăng nhập để đặt trước</a>@endauth
            @endif
            <hr class="my-4"><h5>Thông tin sách</h5><div class="row g-3 small"><div class="col-sm-6"><span class="text-muted">ISBN:</span> {{ $book->isbn }}</div><div class="col-sm-6"><span class="text-muted">Nhà xuất bản:</span> {{ $book->publisher ?: 'Chưa cập nhật' }}</div><div class="col-sm-6"><span class="text-muted">Năm xuất bản:</span> {{ $book->publication_year ?: 'Chưa cập nhật' }}</div><div class="col-sm-6"><span class="text-muted">Thể loại:</span> {{ $book->category?->name }}</div></div>
            <h5 class="mt-4">Giới thiệu</h5><p class="text-muted lh-lg">{{ $book->description ?: 'Thông tin giới thiệu đang được cập nhật.' }}</p>
        </div>
    </div>

    <section class="review-section mt-5" id="reviews">
        <div class="section-heading"><div><span class="eyebrow">READER REVIEWS</span><h2>Đánh giá từ bạn đọc</h2><p>Điểm trung bình {{ number_format((float)($book->reviews_avg_rating ?? 0),1) }}/5 · {{ $book->reviews->count() }} lượt đánh giá</p></div></div>
        @auth
            @if(auth()->user()->role !== 'admin')
            <div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body p-4"><h3 class="h6 mb-3">Chia sẻ cảm nhận của bạn</h3>
                <form method="POST" action="{{ route('reviews.store',$book) }}">@csrf
                    <div class="row g-3"><div class="col-md-3"><label class="form-label" for="rating">Số sao</label><select class="form-select" name="rating" id="rating" required><option value="">Chọn đánh giá</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected((string)old('rating')===(string)$i)>{{ $i }} sao</option>@endfor</select></div><div class="col-md-9"><label class="form-label" for="comment">Nhận xét</label><textarea class="form-control" id="comment" name="comment" rows="2" maxlength="2000" placeholder="Cuốn sách này có gì thú vị?">{{ old('comment') }}</textarea></div></div>
                    <button class="btn btn-primary mt-3">Gửi đánh giá</button><div class="form-text">Mỗi tài khoản có một đánh giá cho mỗi cuốn sách; gửi lại sẽ cập nhật đánh giá cũ.</div>
                </form></div></div>
            @endif
        @else
            <p class="text-muted">Vui lòng <a href="{{ route('login') }}">đăng nhập</a> để gửi đánh giá.</p>
        @endauth
        <div class="row g-3">
        @forelse($book->reviews->sortByDesc('created_at') as $review)
            <div class="col-12"><article class="review-card"><div class="d-flex flex-wrap justify-content-between gap-2"><div><strong>{{ $review->user?->name ?? 'Bạn đọc Bookhub' }}</strong><div class="text-warning">{{ str_repeat('★',(int)$review->rating) }}<span class="text-muted">{{ str_repeat('☆',5-(int)$review->rating) }}</span></div></div><small class="text-muted">{{ $review->created_at?->format('d/m/Y') }}</small></div>@if($review->comment)<p class="mb-0 mt-2 text-muted">{{ $review->comment }}</p>@endif
                @auth @if(auth()->id()===$review->user_id)<form method="POST" action="{{ route('reviews.destroy',$review) }}" class="mt-2" onsubmit="return confirm('Xóa đánh giá này?')">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0">Xóa đánh giá của tôi</button></form>@endif @endauth
            </article></div>
        @empty<div class="col-12"><div class="empty-state py-4"><div>☆</div><h3>Chưa có đánh giá</h3><p class="text-muted">Hãy là người đầu tiên chia sẻ cảm nhận về cuốn sách này.</p></div></div>@endforelse
        </div>
    </section>

    @if($relatedBooks->isNotEmpty())<div class="section-heading mt-5"><div><span class="eyebrow">YOU MAY ALSO LIKE</span><h2>Sách cùng thể loại</h2></div></div><div class="row g-4">@foreach($relatedBooks as $related)<div class="col-6 col-md-3">@include('partials.book-card',['book'=>$related])</div>@endforeach</div>@endif
</div>
@endsection
