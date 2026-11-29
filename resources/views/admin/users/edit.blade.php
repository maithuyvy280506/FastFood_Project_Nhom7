@extends('layouts.app')

@section('content')
<div class="admin-page">
    <section class="admin-panel admin-form-panel">
        <h1>CẬP NHẬT THÔNG TIN NHÂN VIÊN</h1>
        @if($errors->any())
            <div class="admin-alert admin-alert-error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('admin.users.update', $user->id_user) }}">
            @csrf
            @method('PATCH')
            <div class="admin-form-grid">
                <label>Mã người dùng<input class="admin-input is-readonly" value="U{{ str_pad((string) $user->id_user, 3, '0', STR_PAD_LEFT) }}" readonly></label>
                <label>Họ và tên<input class="admin-input" name="name" value="{{ old('name', $user->name) }}" required></label>
                <label>Số điện thoại<input class="admin-input" name="phone" value="{{ old('phone', $user->phone) }}"></label>
                <label>Email<input class="admin-input" type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
                <label>Mật khẩu mới<input class="admin-input" type="password" name="password" minlength="6" placeholder="Để trống nếu không đổi"></label>
                <label>Vai trò<select class="admin-input" disabled><option>Nhân viên</option></select></label>
                <label>Trạng thái<select class="admin-input" disabled><option>{{ $user->status ? 'Active - Hoạt động' : 'Inactive - Ngừng hoạt động' }}</option></select></label>
            </div>
            <div class="admin-form-actions">
                <button type="submit" class="admin-button">LƯU THAY ĐỔI</button>
                <a href="{{ route('admin.users.index') }}" class="admin-button admin-button-muted">HỦY BỎ</a>
            </div>
        </form>
    </section>
</div>
@endsection
