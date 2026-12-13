@extends('layouts.app')

@section('content')
<style>
    .staff-create { --sc-primary:#d65c43; --sc-border:#e2e8f0; --sc-text:#293548; width:100%; min-width:0; }
    .staff-create * { box-sizing:border-box; }
    .staff-create .sc-panel { max-width:900px; margin:0 auto; padding:24px; background:#fff; border:1px solid var(--sc-border); border-radius:12px; }
    .staff-create .sc-heading { display:flex; align-items:center; gap:12px; padding-bottom:18px; border-bottom:1px solid #eef0f4; margin-bottom:20px; }
    .staff-create .sc-icon { width:42px; height:42px; flex-shrink:0; display:grid; place-items:center; background:#fff0e8; color:var(--sc-primary); border-radius:9px; font-size:18px; }
    .staff-create .sc-heading h1 { margin:0; color:var(--sc-primary); font-size:var(--ff-font-title,16px); text-align:left; font-weight:700; }
    .staff-create .sc-heading p { margin:4px 0 0; color:#64748b; font-size:12px; }
    .staff-create .sc-section { margin:0 0 20px; padding:0; border:0; min-width:0; }
    .staff-create .sc-section-title { margin:0 0 12px; padding:0; font-size:var(--ff-font-heading,14px); color:var(--sc-text); font-weight:700; }
    .staff-create .sc-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px 20px; align-items:start; }
    .staff-create .sc-field { display:flex; flex-direction:column; gap:6px; min-width:0; }
    .staff-create .sc-label { font-size:var(--ff-font-text,12px); font-weight:600; color:var(--sc-text); margin:0; }
    .staff-create .admin-input { display:block; width:100%; min-width:0; height:40px; min-height:40px; padding:8px 12px; margin:0; border:1px solid var(--sc-border); border-radius:7px; background:#fff; color:var(--sc-text); font:inherit; font-size:var(--ff-font-control,12px); outline:none; box-shadow:none; }
    .staff-create .admin-input:focus { border-color:var(--sc-primary); box-shadow:0 0 0 3px rgba(214,92,67,.09); }
    .staff-create .admin-input.is-readonly,.staff-create .admin-input:disabled { background:#f1f3f5; color:#64748b; opacity:1; cursor:default; }
    .staff-create .staff-field-error { display:block; color:#c0392b; font-size:12px; line-height:1.4; }
    .staff-create .admin-input[aria-invalid="true"] { border-color:#e74c3c; }
    .staff-create .staff-required { color:#e74c3c; }
    .staff-create .staff-hint { color:#64748b; font-size:11px; line-height:1.4; }
    .staff-create .sc-password { position:relative; }
    .staff-create .sc-password input { padding-right:44px; }
    .staff-create .sc-eye { position:absolute; right:0; top:0; width:42px; height:40px; display:grid; place-items:center; border:0; background:transparent; color:#64748b; cursor:pointer; font-size:14px; }
    .staff-create .sc-eye:focus-visible { outline:2px solid var(--sc-primary); outline-offset:-4px; border-radius:7px; }
    .staff-create .sc-actions { display:flex; justify-content:flex-end; gap:10px; padding-top:18px; border-top:1px solid #eef0f4; }
    .staff-create .sc-actions .admin-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:38px; padding:9px 16px; margin:0; font-size:var(--ff-font-control,12px); border-radius:7px; text-decoration:none; }

    /* Responsive riêng cho form, không thay đổi layout chung. */
    .staff-create { container-type:inline-size; container-name:staff-form; --sc-input-height:36px; }
    .staff-create .sc-panel { width:100%; max-width:none; padding:clamp(14px,2vw,24px); }
    .staff-create .sc-heading { gap:10px; padding-bottom:12px; margin-bottom:14px; }
    .staff-create .sc-icon { width:36px; height:36px; font-size:16px; }
    .staff-create .sc-section { margin-bottom:14px; }
    .staff-create .sc-section-title { margin-bottom:8px; }
    .staff-create .sc-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px 18px; }
    .staff-create .sc-field { gap:4px; }
    .staff-create .admin-input { height:var(--sc-input-height); min-height:var(--sc-input-height); padding:7px 10px; }
    .staff-create .sc-password input { padding-right:44px; }
    .staff-create .sc-eye { height:var(--sc-input-height); }
    .staff-create .sc-actions { padding-top:12px; }
    .staff-create .sc-actions .admin-button { min-height:34px; padding:7px 14px; }
    @container staff-form (max-width:580px) {
        .staff-create .sc-panel { padding:12px; }
        .staff-create .sc-grid { grid-template-columns:minmax(0,1fr); gap:10px; }
        .staff-create .sc-heading h1 { font-size:15px; }
        .staff-create .sc-heading p { font-size:11px; }
        .staff-create .sc-section-title { font-size:13px; }
        .staff-create .sc-label { font-size:12px; }
        .staff-create .admin-input { height:44px; min-height:44px; font-size:16px; }
        .staff-create .sc-eye { height:44px; width:44px; }
        .staff-create .sc-actions { gap:8px; }
        .staff-create .sc-actions .admin-button { flex:1; min-width:0; min-height:44px; padding:8px 5px; font-size:12px; white-space:normal; text-align:center; }
    }
    @media(max-width:600px) {
        .staff-create .sc-panel { padding:12px; }
        .staff-create .sc-grid { grid-template-columns:minmax(0,1fr); gap:10px; }
        .staff-create .admin-input { height:44px; min-height:44px; font-size:16px; }
        .staff-create .sc-eye { height:44px; }
        .staff-create .sc-actions .admin-button { flex:1; min-width:0; min-height:44px; padding:8px 5px; white-space:normal; }
    }
</style>
<div class="admin-page staff-create">
    <section class="sc-panel">
        <div class="sc-heading">
            <span class="sc-icon"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
            <div><h1>THÊM NHÂN VIÊN MỚI</h1><p>Nhập thông tin để tạo tài khoản nhân viên.</p></div>
        </div>
        @if($errors->any())
            <div class="admin-alert admin-alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <form action="{{ route('admin.users.store') }}" method="POST" id="staffCreateForm">
            @csrf
            <fieldset class="sc-section">
                <legend class="sc-section-title">Thông tin nhân viên</legend>
                <div class="sc-grid">
                    <div class="sc-field">
                        <label class="sc-label" for="staffCode">Mã người dùng</label>
                        <input id="staffCode" class="admin-input is-readonly" value="{{ $nextUserCode }}" readonly>
                    </div>
                    <div class="sc-field">
                        <label class="sc-label" for="staffName">Họ và tên <span class="staff-required">*</span></label>
                        <input id="staffName" class="admin-input" name="name" value="{{ old('name') }}" placeholder="Nhập họ và tên" maxlength="255" autocomplete="name" required @error('name') aria-invalid="true" @enderror>
                        @error('name')<small class="staff-field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="sc-field">
                        <label class="sc-label" for="staffEmail">Email <span class="staff-required">*</span></label>
                        <input id="staffEmail" class="admin-input" type="email" name="email" value="{{ old('email') }}" placeholder="example@gmail.com" maxlength="255" autocomplete="email" required @error('email') aria-invalid="true" @enderror>
                        @error('email')<small class="staff-field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="sc-field">
                        <label class="sc-label" for="staffPhone">Số điện thoại <span class="staff-required">*</span></label>
                        <input id="staffPhone" class="admin-input" type="tel" inputmode="numeric" name="phone" value="{{ old('phone') }}" minlength="10" maxlength="10" pattern="0[35789][0-9]{8}" placeholder="Nhập 10 chữ số" autocomplete="tel-national" required @error('phone') aria-invalid="true" @enderror>
                        @error('phone')<small class="staff-field-error">{{ $message }}</small>@enderror
                    </div>
                </div>
            </fieldset>
            <fieldset class="sc-section">
                <legend class="sc-section-title">Thông tin tài khoản</legend>
                <div class="sc-grid">
                    <div class="sc-field">
                        <label class="sc-label" for="staffRole">Vai trò</label>
                        <input id="staffRole" class="admin-input is-readonly" value="Nhân viên" readonly>
                    </div>
                    <div class="sc-field">
                        <label class="sc-label" for="staffStatus">Trạng thái</label>
                        <input id="staffStatus" class="admin-input is-readonly" value="Active - Hoạt động" readonly>
                    </div>
                    <div class="sc-field">
                        <label class="sc-label" for="staffPassword">Mật khẩu <span class="staff-required">*</span></label>
                        <div class="sc-password">
                            <input id="staffPassword" class="admin-input" type="password" name="password" placeholder="Nhập mật khẩu" minlength="6" maxlength="72" autocomplete="new-password" required aria-describedby="staffPasswordHint" @error('password') aria-invalid="true" @enderror>
                            <button type="button" class="sc-eye" id="staffPasswordToggle" aria-label="Hiện mật khẩu" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                        </div>
                        <small id="staffPasswordHint" class="staff-hint">Từ 6 đến 72 ký tự.</small>
                        @error('password')<small class="staff-field-error">{{ $message }}</small>@enderror
                    </div>
                </div>
            </fieldset>
            <div class="sc-actions">
                <a href="{{ route('admin.users.index') }}" class="admin-button admin-button-muted">HỦY BỎ</a>
                <button type="submit" class="admin-button"><i class="" aria-hidden="true"></i> LƯU</button>
            </div>
        </form>
    </section>
</div>
<script>
    (() => {
        const form = document.getElementById('staffCreateForm');
        if (!form) return;
        const password = document.getElementById('staffPassword');
        const toggle = document.getElementById('staffPasswordToggle');
        toggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(show));
            toggle.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            toggle.querySelector('i').className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        });
        const rules = {
            name: [v => /^[\p{L}\p{M}]+(?:[ '-]+[\p{L}\p{M}]+)*$/u.test(v.trim()), 'Họ tên chỉ được chứa chữ cái, khoảng trắng, dấu gạch nối hoặc dấu nháy.'],
            email: [v => /^[a-z0-9]+(?:\.[a-z0-9]+)*@gmail\.com$/i.test(v.trim()), 'Vui lòng nhập đúng địa chỉ Gmail (@gmail.com).'],
            phone: [v => /^0[35789][0-9]{8}$/.test(v), 'Số điện thoại phải gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.'],
            password: [v => v.length >= 6 && v.length <= 72, 'Mật khẩu phải từ 6 đến 72 ký tự.']
        };
        Object.entries(rules).forEach(([name, [test, message]]) => {
            const input = form.elements.namedItem(name);
            const validate = () => input.setCustomValidity(test(input.value) ? '' : message);
            input.addEventListener('input', validate);
            input.addEventListener('change', validate);
            input.addEventListener('invalid', validate);
            validate();
        });
        form.addEventListener('submit', event => {
            Object.entries(rules).forEach(([name, [test, message]]) => {
                const input = form.elements.namedItem(name);
                input.setCustomValidity(test(input.value) ? '' : message);
            });
            if (!form.reportValidity()) event.preventDefault();
        });
    })();
</script>
@endsection
