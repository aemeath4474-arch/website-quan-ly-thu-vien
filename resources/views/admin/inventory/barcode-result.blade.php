@extends('layouts.admin')
@section('title','Kết quả tra cứu mã vạch')
@section('admin-content')
<div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4"><h1 class="admin-title">Kết quả tra cứu sách</h1><h2 class="h5">{{ $book->title }}</h2><p class="text-muted">ISBN: {{ $book->isbn }} · Barcode: {{ $book->barcode ?: 'Chưa gán' }}</p><p>Tổng bản: {{ $book->total_copies }} · Khả dụng: {{ $book->available_copies }}</p><a class="btn btn-primary" href="{{ route('admin.books.edit',$book) }}">Cập nhật sách</a><a class="btn btn-outline-secondary" href="{{ route('admin.inventory.advanced') }}">Quay lại</a></div></div>
@endsection