@extends('layouts.app')

@section('content')
<div class="admin-page">
    <section class="admin-panel admin-form-panel">
        <h1>THÊM NHÂN VIÊN MỚI</h1>
        @if($errors->any())
            <div class="admin-alert admin-alert-error">{{ $errors->first() }}</div>
        @endif
        <form action="{{ route('admin.users.store') }}" method="POST">
            @csrf
            <div class="admin-form-grid">
                <label>Mã người dùng
                    <input class="admin-input is-readonly" value="{{ $nextUserCode }}" readonly>
                </label>
                <label>Mật khẩu
                    <input class="admin-input" type="password" name="password" placeholder="Nhập mật khẩu" required>
                </label>
                <label>Họ và tên
                    <input class="admin-input" name="name" value="{{ old('name') }}" placeholder="Nhập họ và tên" required>
                </label>
                <label>SĐT
                    <input class="admin-input" type="tel" inputmode="numeric" name="phone" value="{{ old('phone') }}" minlength="10" maxlength="10" pattern="[0-9]{10}" placeholder="Nhập 10 chữ số">
                </label>
                <label>Email
                    <input class="admin-input" type="email" name="email" value="{{ old('email') }}" placeholder="example@gmail.com" required>
                </label>
                <label>Vai trò
                    <input type="text" class="admin-input" value="Nhân viên" readonly style="background-color: #f3f4f6; cursor: not-allowed;" />
                    <input type="hidden" name="Role" value="Staff" />
                </label>
                <label>Trạng thái
                    <select class="admin-input" disabled>
                        <option>Active - Hoạt động</option>
                    </select>
                </label>
            </div>
            <div class="admin-form-actions">
                <button type="submit" class="admin-button">LƯU TẠO MỚI</button>
                <a href="{{ route('admin.users.index') }}" class="admin-button admin-button-muted">HỦY BỎ</a>
            </div>
        </form>
    </section>
</div>
@endsection
