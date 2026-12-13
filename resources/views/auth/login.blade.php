@php
    $authMode = request('mode');
    $resetEmail = session('password_reset_email');
    $showOtpForm = $resetEmail && ! request()->boolean('change_email');
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - FastFood Delivery</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <style>
        :root { --bg-color: #EFEAE4; --card-bg: #FAF7F2; --primary-brown: #e74c3c; --primary-hover: #c0392b; --text-dark: #e74c3c; --text-muted: #e74c3c; --border-color: #e74c3c; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background-color: var(--bg-color); display: flex; justify-content: center; align-items: center; min-height: 100dvh; padding: 16px; position: relative; }
        body::after { content: ''; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0, 0, 0, 0.35); z-index: 0; pointer-events: none; }
        .page-bg-img { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; object-fit: cover; filter: blur(8px) brightness(0.9); transform: scale(1.05); z-index: -1; }
        .container { position: relative; width: 850px; height: 540px; background-color: var(--card-bg); border-radius: 24px; box-shadow: 0 0 20px rgba(255, 255, 255, 0.4); overflow: hidden; display: flex; z-index: 1; }
        .forms-wrapper { position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; }
        .form-box { width: 50%; height: 100%; padding: 35px 45px; display: flex; flex-direction: column; justify-content: center; transition: all 0.6s ease-in-out; opacity: 0; z-index: 1; pointer-events: none; }
        .form-box.login-box { position: absolute; right: 0; opacity: 1; z-index: 2; pointer-events: all; }
        .form-box.register-box, .form-box.forgot-box { position: absolute; left: 0; }
        .forgot-box { overflow-y: auto; justify-content: safe center; }
        .forgot-box .subtitle, .forgot-box .alert, .forgot-box .input-group { margin-bottom: 12px; }
        .reset-actions { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 8px 14px; margin-top: 12px; font-size: var(--ff-font-small); }
        .reset-actions a, .reset-actions button { color: var(--text-dark); text-decoration: underline; }
        .reset-actions button { border: 0; background: transparent; cursor: pointer; font: inherit; }
        .container.mode-register .login-box, .container.mode-register .forgot-box { opacity: 0; z-index: 1; pointer-events: none; }
        .container.mode-register .register-box { opacity: 1; z-index: 2; pointer-events: all; }
        .container.mode-forgot .login-box, .container.mode-forgot .register-box { opacity: 0; z-index: 1; pointer-events: none; }
        .container.mode-forgot .forgot-box { opacity: 1; z-index: 2; pointer-events: all; }
        h2 { font-family: 'Playfair Display', serif; font-size: var(--ff-font-title); color: var(--text-dark); margin-bottom: 4px; }
        .subtitle { font-size: var(--ff-font-text); color: var(--text-muted); margin-bottom: 24px; }
        .alert { padding: 10px 12px; border-radius: 8px; margin-bottom: 18px; font-size: var(--ff-font-small); display: flex; align-items: center; gap: 8px; font-weight: 500; }
        .alert-error { color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; }
        .alert-success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; }
        .input-group { position: relative; margin-bottom: 18px; }
        .input-group i { position: absolute; left: 0; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px; }
        .input-group input { width: 100%; padding: 8px 10px 8px 28px; border: none; border-bottom: 1px solid var(--border-color); background: transparent; outline: none; font-size: var(--ff-font-control); color: var(--text-dark); transition: border-color 0.3s; }
        .input-group input:focus { border-bottom-color: var(--primary-brown); }
        .input-group input::placeholder { color: #e74c3c; opacity: 0.8; }
        .options { display: flex; justify-content: space-between; align-items: center; font-size: var(--ff-font-small); color: var(--text-muted); margin-bottom: 22px; }
        .forgot-pass { color: var(--text-muted); text-decoration: none; font-weight: 500; text-align: right; }
        .forgot-pass:hover { text-decoration: underline; }
        .btn-submit { width: 100%; padding: 13px; background-color: var(--primary-brown); color: #ffffff; border: none; border-radius: 25px; font-size: var(--ff-font-control); font-weight: 600; letter-spacing: 1px; cursor: pointer; transition: background 0.3s; margin-top: 5px; }
        .btn-submit:hover { background-color: var(--primary-hover); }
        .toggle-text { text-align: center; margin-top: 20px; font-size: var(--ff-font-small); color: var(--text-muted); }
        .toggle-text a { color: var(--text-dark); font-weight: 600; text-decoration: none; margin-left: 4px; }
        .toggle-text a:hover { text-decoration: underline; }
        .overlay-container { position: absolute; top: 0; left: 0; width: 50%; height: 100%; overflow: hidden; transition: transform 0.6s ease-in-out; z-index: 5; }
        .container.mode-register .overlay-container, .container.mode-forgot .overlay-container { transform: translateX(100%); }
        .overlay-bg { position: relative; width: 100%; height: 100%; padding: 40px; display: flex; flex-direction: column; justify-content: space-between; color: #ffffff; }
        .overlay-img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0; opacity: 0; transition: opacity 0.6s ease-in-out; }
        .img-login { opacity: 1; }
        .container.mode-register .img-login, .container.mode-forgot .img-login { opacity: 0; }
        .container.mode-register .img-register { opacity: 1; }
        .container.mode-forgot .img-forgot { opacity: 1; }
        .overlay-bg::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to bottom, rgba(0,0,0,0.3), rgba(0,0,0,0.6)); z-index: 1; }
        .banner-text-box { position: absolute; bottom: 40px; left: 40px; right: 40px; opacity: 0; z-index: 2; transition: opacity 0.6s ease-in-out; }
        .text-login { opacity: 1; }
        .container.mode-register .text-login, .container.mode-forgot .text-login { opacity: 0; }
        .container.mode-register .text-register { opacity: 1; }
        .container.mode-forgot .text-forgot { opacity: 1; }
        .banner-text-box h1 { font-family: 'Playfair Display', serif; font-size: var(--ff-font-title); line-height: 1.2; margin-bottom: 8px; }
        .banner-text-box p { font-size: 12px; opacity: 0.9; line-height: 1.5; font-weight: 300; }

        /* Font riêng cho trang xác thực trên laptop / desktop. */
        body > #container.container {
            --ff-font-title: 30px;
            --ff-font-text: 16px;
            --ff-font-control: 16px;
            --ff-font-small: 14px;
        }
        @media (min-width: 761px) and (min-height: 541px), (min-width: 961px) {
            #container.container { width: min(850px, 100%); height: 560px; }
            #container .form-box { overflow-y: auto; justify-content: safe center; line-height: 1.5; }
            #container h2 { font-size: 30px; line-height: 1.25; }
            #container .subtitle { font-size: 16px; }
            #container .input-group input { font-size: 16px; min-height: 42px; }
            #container .input-group i { font-size: 16px; }
            #container .btn-submit { font-size: 16px; }
            #container .options, #container .toggle-text, #container .reset-actions, #container .alert { font-size: 14px; }
            #container .banner-text-box h1 { font-size: 32px; }
            #container .banner-text-box p { font-size: 15px; }
        }
        /* Responsive riêng cho trang xác thực, không ảnh hưởng admin.css. */
        @media (max-width: 760px), (max-width: 960px) and (max-height: 540px) {
            html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }
            body { min-height: 100vh; min-height: 100dvh; height: auto; padding: 12px; align-items: flex-start; overflow-y: auto; }
            body > #container.container {
                --ff-font-title: 22px;
                --ff-font-text: 13px;
                --ff-font-control: 14px;
                --ff-font-small: 12px;
                width: 100%; max-width: 480px; min-width: 0;
                height: auto; min-height: 0; max-height: none;
                margin: auto; padding: 0; flex-direction: column;
                border-radius: 18px; flex-shrink: 0;
            }
            #container .overlay-container {
                display: block; position: relative; inset: auto;
                width: 100%; height: clamp(120px, 34vw, 180px);
                transform: none; flex-shrink: 0;
            }
            #container .overlay-bg { padding: 0; }
            #container .banner-text-box { bottom: 14px; left: 20px; right: 20px; text-align: center; }
            #container .banner-text-box h1 { font-size: 19px; margin: 0; }
            #container .banner-text-box p { display: none; }
            #container .forms-wrapper { position: static; width: 100%; height: auto; min-width: 0; display: block; }
            #container .forms-wrapper .form-box {
                position: static; display: none; width: 100%; height: auto;
                min-width: 0; max-height: none; padding: 20px clamp(16px, 5vw, 28px);
                overflow: visible; overflow-wrap: anywhere; justify-content: flex-start;
                font-size: 14px; line-height: 1.5;
            }
            #container:not(.mode-register, .mode-forgot) .login-box,
            #container.mode-register .register-box,
            #container.mode-forgot .forgot-box { display: flex; }
            #container h2 { font-size: clamp(20px, 5.5vw, 23px); line-height: 1.25; margin-bottom: 8px; }
            #container .subtitle { font-size: 13px; line-height: 1.55; margin-bottom: 20px; }
            #container .input-group { margin-bottom: 14px; min-width: 0; }
            #container .input-group input {
                min-height: 44px; width: 100%; min-width: 0;
                font-size: 14px; line-height: 1.5;
                padding: 9px 12px 9px 36px;
                border: 1px solid #e0d4cb; border-radius: 9px; background: #fff;
            }
            #container .input-group input:focus { border-color: var(--primary-brown); box-shadow: 0 0 0 3px rgba(231,76,60,.1); }
            #container .input-group i { left: 13px; font-size: 14px; pointer-events: none; }
            #container .input-group input[name="otp"] { letter-spacing: 2px; font-weight: 600; }
            #container .btn-submit { min-height: 44px; font-size: 14px; line-height: 1.4; border-radius: 9px; padding: 12px; letter-spacing: .3px; }
            #container .options { justify-content: flex-end; margin-bottom: 12px; }
            #container .options, #container .toggle-text, #container .reset-actions, #container .alert { font-size: 12px; line-height: 1.5; }
            #container .options a, #container .toggle-text a, #container .reset-actions a, #container .reset-actions button { display: inline-flex; align-items: center; min-height: 44px; }
            #container .toggle-text { margin-top: 14px; }
            #container .alert { align-items: flex-start; margin-bottom: 14px; }
            #container .alert i { flex-shrink: 0; margin-top: 3px; }
            #container .reset-actions { gap: 4px 14px; }
        }
        @media (max-width: 360px) {
            body { padding: 8px; }
            #container .forms-wrapper .form-box { padding: 20px 16px; }
        }
        @media (max-width: 960px) and (max-height: 540px) {
            #container .overlay-container { height: 100px; }
            #container .forms-wrapper .form-box { padding-block: 20px; }
        }
        @supports (-webkit-touch-callout: none) {
            @media (max-width: 760px) {
                #container .input-group input { font-size: 16px; }
            }
        }
    </style>
</head>
<body>
    <img src="{{ asset('https://channel.vcmedia.vn/prupload/439/2017/01/img20170115215316777.jpg') }}" alt="Background" class="page-bg-img">

    <div @class(['container', 'mode-register' => $authMode === 'register', 'mode-forgot' => $authMode === 'forgot']) id="container">
        <div class="overlay-container">
            <div class="overlay-bg">
                <img src="{{ asset('https://channel.vcmedia.vn/prupload/439/2017/01/img20170115215316777.jpg') }}" class="overlay-img img-login" alt="Matcha Milk Tea">
                <img src="{{ asset('https://lypham.vn/wp-content/uploads/2024/10/cach-nau-tra-sua-tran-chau-duong-den.jpg') }}" class="overlay-img img-register" alt="Brown Sugar Boba">
                <img src="{{ asset('https://bizweb.dktcdn.net/100/004/714/articles/tra-sua-kem-trung-dua-nuong-2.png?v=1645148134910') }}" class="overlay-img img-forgot" alt="Egg Cream Milk Tea">

                <div class="banner-text-box text-login">
                    <h1>Matcha Latte</h1>
                    <p>Trà sữa Matcha thơm lừng đậm vị trà Uji Nhật Bản, hòa quyện cùng lớp sữa tươi béo ngậy thanh mát.</p>
                </div>
                <div class="banner-text-box text-register">
                    <h1>Brown Sugar</h1>
                    <p>Trân châu đường đen dẻo mềm, đượm vị ngọt ngào caramel quyện cùng sữa tươi trọn vị thơm ngon.</p>
                </div>
                <div class="banner-text-box text-forgot">
                    <h1>Egg Cream Tea</h1>
                    <p>Lớp kem trứng nướng sánh mịn, béo ngậy cháy xém nhẹ kết hợp cùng nền trà đậm vị tạo nét cuốn hút.</p>
                </div>
            </div>
        </div>

        <div class="forms-wrapper">
            <!-- LOGIN -->
            <div class="form-box login-box">
                <h2>Chào mừng</h2>
                <p class="subtitle">Đăng nhập vào tài khoản của bạn</p>
                
                @if (session('error'))
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif

                <!-- Thêm id="loginForm" để bắt sự kiện kiểm tra mật khẩu -->
                <form id="loginForm" action="{{ url('/login') }}" method="post">
                    @csrf
                    <div class="input-group">
                        <i class="fa-regular fa-envelope"></i>
                        <input type="text" name="Username" placeholder="Email" autocomplete="email" required />
                    </div>
                    <div class="input-group">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" id="loginPassword" name="Password" placeholder="Mật khẩu" required />
                    </div>
                    <!-- Khu vực hiển thị thông báo lỗi client-side cho Login -->
                    <div id="loginError" class="alert alert-error" style="display: none;">
                        <i class="fa-solid fa-circle-exclamation"></i> <span id="loginErrorText"></span>
                    </div>
                    <div class="options">
                        <a href="{{ route('login', ['mode' => 'forgot']) }}" id="toForgot" class="forgot-pass">Quên mật khẩu?</a>
                    </div>
                    <button type="submit" class="btn-submit">ĐĂNG NHẬP</button>
                </form>
                <p class="toggle-text">
                    Chưa có tài khoản? <a href="{{ route('login', ['mode' => 'register']) }}" id="toRegister">Tạo tài khoản</a>
                </p>
            </div>

            <!-- REGISTER -->
            <div class="form-box register-box">
                <h2>Tạo tài khoản</h2>
                <p class="subtitle">Đăng ký thành viên mới</p>
                
                @if (session('error'))
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
                    </div>
                @endif

                <!-- Thêm id="registerForm" để bắt sự kiện kiểm tra mật khẩu -->
                <form id="registerForm" action="{{ url('/register') }}" method="post">
                    @csrf
                    <div class="input-group">
                        <i class="fa-regular fa-user"></i>
                        <input type="text" name="FullName" placeholder="Họ và tên" required />
                    </div>
                    <div class="input-group">
                        <i class="fa-solid fa-phone"></i>
                        <input type="tel" name="Phone" placeholder="Số điện thoại" required />
                    </div>
                    <div class="input-group">
                        <i class="fa-regular fa-envelope"></i>
                        <input type="email" name="Email" placeholder="Email" required />
                    </div>
                    <div class="input-group">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" id="registerPassword" name="Password" placeholder="Mật khẩu" autocomplete="new-password" required />
                    </div>
                    <div class="input-group">
                        <i class="fa-solid fa-shield-halved"></i>
                        <input type="password" name="ConfirmPassword" placeholder="Xác nhận mật khẩu" autocomplete="new-password" required />
                    </div>
                    <!-- Khu vực hiển thị thông báo lỗi client-side cho Register -->
                    <div id="registerError" class="alert alert-error" style="display: none;">
                        <i class="fa-solid fa-circle-exclamation"></i> <span id="registerErrorText"></span>
                    </div>
                    <button type="submit" class="btn-submit">ĐĂNG KÝ</button>
                </form>
                <p class="toggle-text">
                    Đã có tài khoản? <a href="{{ route('login') }}" class="toLogin">Đăng nhập</a>
                </p>
            </div>

            <!-- FORGOT PASSWORD -->
            <div class="form-box forgot-box">
                <h2>Đặt lại mật khẩu</h2>
                <p class="subtitle">
                    @if ($showOtpForm)
                        Nhập mã OTP gửi đến <strong>{{ $resetEmail }}</strong>.
                    @else
                        Nhập địa chỉ Gmail đã đăng ký để nhận mã OTP.
                    @endif
                </p>

                @if ($errors->passwordReset->any())
                    <div class="alert alert-error" role="alert">{{ $errors->passwordReset->first() }}</div>
                @endif
                @if (session('password_reset_status'))
                    <div class="alert alert-success" role="status">{{ session('password_reset_status') }}</div>
                @endif

                @if ($showOtpForm)
                    <form action="{{ route('password.update') }}" method="post">
                        @csrf
                        <div class="input-group">
                            <i class="fa-solid fa-shield-halved"></i>
                            <input name="otp" type="text" inputmode="numeric" autocomplete="one-time-code"
                                   pattern="[0-9]{6}" maxlength="6" placeholder="Mã OTP 6 chữ số" aria-label="Mã OTP" required>
                        </div>
                        <div class="input-group">
                            <i class="fa-solid fa-key"></i>
                            <input name="password" type="password" autocomplete="new-password" minlength="6"
                                   maxlength="72" placeholder="Mật khẩu mới" aria-label="Mật khẩu mới" required>
                        </div>
                        <div class="input-group">
                            <i class="fa-solid fa-key"></i>
                            <input name="password_confirmation" type="password" autocomplete="new-password"
                                   minlength="6" maxlength="72" placeholder="Xác nhận mật khẩu mới"
                                   aria-label="Xác nhận mật khẩu mới" required>
                        </div>
                        <button type="submit" class="btn-submit">ĐỔI MẬT KHẨU</button>
                    </form>
                    <div class="reset-actions">
                        <form action="{{ route('password.otp') }}" method="post">
                            @csrf
                            <input type="hidden" name="email" value="{{ $resetEmail }}">
                            <button type="submit">Gửi lại mã</button>
                        </form>
                        <a href="{{ route('login', ['mode' => 'forgot', 'change_email' => 1]) }}">Dùng Gmail khác</a>
                    </div>
                @else
                    <form action="{{ route('password.otp') }}" method="post">
                        @csrf
                        <div class="input-group">
                            <i class="fa-regular fa-envelope"></i>
                            <input name="email" type="email" autocomplete="email" maxlength="255"
                                   value="{{ old('email', $resetEmail) }}" placeholder="Gmail đã đăng ký"
                                   aria-label="Gmail đã đăng ký" required>
                        </div>
                        <button type="submit" class="btn-submit">GỬI MÃ OTP</button>
                    </form>
                @endif
                <p class="toggle-text"><a href="{{ route('login') }}" class="toLogin">Quay lại đăng nhập</a></p>
            </div>
        </div>
    </div>

    <script>
        const container = document.getElementById('container');
        const toRegisterBtn = document.getElementById('toRegister');
        const toForgotBtn = document.getElementById('toForgot');
        const toLoginBtns = document.querySelectorAll('.toLogin');

        toRegisterBtn.addEventListener('click', (e) => {
            e.preventDefault();
            container.classList.remove('mode-forgot');
            container.classList.add('mode-register');
        });

        toForgotBtn.addEventListener('click', (e) => {
            e.preventDefault();
            container.classList.remove('mode-register');
            container.classList.add('mode-forgot');
        });

        toLoginBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                container.classList.remove('mode-register', 'mode-forgot');
            });
        });

        // ========================================================
        // KIỂM TRA ĐỘ DÀI MẬT KHẨU TRÊN CLIENT (TRƯỚC KHI SUBMIT)
        // ========================================================
        
        // 1. Form Đăng nhập
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const password = document.getElementById('loginPassword').value;
            const errorDiv = document.getElementById('loginError');
            const errorText = document.getElementById('loginErrorText');

            if (password.length < 6) {
                e.preventDefault(); // Chặn không cho gửi form lên server
                errorText.innerText = "Mật khẩu phải trên 6 kí tự";
                errorDiv.style.display = 'flex';
            } else {
                errorDiv.style.display = 'none';
            }
        });

        // 2. Form Đăng ký
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('registerPassword').value;
            const errorDiv = document.getElementById('registerError');
            const errorText = document.getElementById('registerErrorText');

            if (password.length < 6) {
                e.preventDefault(); // Chặn không cho gửi form lên server
                errorText.innerText = "Mật khẩu phải trên 6 kí tự";
                errorDiv.style.display = 'flex';
            } else {
                errorDiv.style.display = 'none';
            }
        });

    </script>
</body>
</html>
