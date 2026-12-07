@extends('layouts.admin')
@section('admin-content')
<div class="container-fluid py-3">
    <h1 class="h4 mb-3">Vai trò và phân quyền nghiệp vụ</h1>
    <div class="alert alert-info">Tài khoản có role hệ thống admin luôn có quyền quản trị. Các tài khoản nhân viên chỉ truy cập đúng nhóm nghiệp vụ được cấp.</div>

    <h2 class="h5 mt-4">1. Ma trận quyền theo vai trò</h2>
    @foreach($roles as $role)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>{{ $role->label }} <span class="text-muted">({{ $role->name }})</span></strong>
                <span class="badge bg-secondary">{{ $role->permissions->count() }} quyền</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.roles.permissions', $role) }}">
                    @csrf @method('PATCH')
                    <div class="row g-2">
                        @foreach($permissions as $permission)
                            <div class="col-md-6 col-xl-4">
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($role->permissions->contains('id', $permission->id))>
                                    <span class="form-check-label"><strong>{{ $permission->label }}</strong><small class="d-block text-muted">{{ $permission->name }}</small></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <button class="btn btn-sm btn-primary mt-3">Lưu ma trận quyền</button>
                </form>
            </div>
        </div>
    @endforeach

    <h2 class="h5 mt-4">2. Gán vai trò cho nhân viên</h2>
    @foreach($users as $user)
        <div class="card mb-2">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div><strong>{{ $user->name }}</strong><div class="small text-muted">{{ $user->email }} · Role hệ thống: {{ $user->role }}</div></div>
                @if($user->isAdmin())
                    <span class="badge bg-dark">Quản trị hệ thống – không chỉnh tại đây</span>
                @else
                    <form method="POST" action="{{ route('admin.roles.assign', $user) }}" class="d-flex flex-wrap align-items-center gap-3">
                        @csrf @method('PATCH')
                        @foreach($roles as $role)
                            <label class="form-check-label"><input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->id }}" @checked($user->roles->contains('id', $role->id))> {{ $role->label }}</label>
                        @endforeach
                        <button class="btn btn-sm btn-primary">Lưu vai trò</button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
    {{ $users->links() }}
</div>
@endsection
