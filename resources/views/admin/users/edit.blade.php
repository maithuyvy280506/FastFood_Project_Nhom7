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
                <label>Mã người dùng
                    <input class="admin-input is-readonly" value="U{{ str_pad((string) $user->id_user, 3, '0', STR_PAD_LEFT) }}" readonly>
                </label>
                <label>Tên đăng nhập
                    <input class="admin-input is-readonly" value="{{ \Illuminate\Support\Str::before($user->email, '@') }}" readonly>
                </label>
                <label>Họ và tên
                    <input class="admin-input" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required>
                </label>
                <label>SĐT
                    <input class="admin-input" type="tel" inputmode="numeric" name="phone" value="{{ old('phone', $user->phone) }}" minlength="10" maxlength="10" pattern="[0-9]{10}">
                </label>
                <label>Email
                    <input class="admin-input" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
                </label>
                <label>Mật khẩu mới
                    <input class="admin-input" type="password" name="password" minlength="6" placeholder="Để trống nếu không đổi">
                </label>
                <label>
                    <span>Chức vụ</span>
                    <select class="admin-input" name="role" required>
                        <option value="2" @selected((int) old('role', $user->role) === 2)>
                            Nhân viên
                        </option>
                        <option value="1" @selected((int) old('role', $user->role) === 1)>
                            Quản trị viên
                        </option>
                    </select>
                    @error('role')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>                
                <label>Trạng thái
                    <select class="admin-input" name="status" required>
                        <option value="1" @selected(old('status', $user->status) == 1)>Active - Hoạt động</option>
                        <option value="0" @selected(old('status', $user->status) == 0)>Inactive - Ngừng hoạt động</option>
                    </select>
                </label>
            </div>
            <div class="admin-form-actions">
                <button type="submit" class="admin-button">LƯU THAY ĐỔI</button>
                <a href="{{ route('admin.users.index') }}" class="admin-button admin-button-muted">HỦY BỎ</a>
            </div>
        </form>
    </section>
</div>
@endsection
