<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Thanh toán VietQR với SePay và ngrok

Khách chọn **Chuyển khoản ngân hàng** rồi đặt hàng. Trang chi tiết đơn mở ở mã VietQR với số tiền cuối cùng, gồm phí giao hàng và ưu đãi đã áp dụng. Khách kiểm tra thông tin thụ hưởng, số tiền và giữ nguyên nội dung khi chuyển. Trang đơn kiểm tra trạng thái khoảng mỗi giây khi đang mở và hiện **Thanh toán thành công** sau khi Laravel xác minh giao dịch.

### 1. Liên kết tài khoản nhận tiền và cấu hình Laravel

Đăng nhập SePay, vào **Tài khoản ngân hàng** và liên kết tài khoản của bạn. Chọn phương thức kết nối có hỗ trợ thông báo **Tiền vào** cho loại tài khoản đang dùng. Xem yêu cầu tài khoản ảo (VA) theo ngân hàng. [Tài khoản ngân hàng trên SePay](https://developer.sepay.vn/vi/sepay-webhooks/tai-khoan-ngan-hang)

Điền các biến sau vào `.env` hiện tại của dự án. `Vietcombank` là ví dụ về mã ngân hàng. Thay số tài khoản và tên chủ tài khoản bằng thông tin của bạn. Điền khóa webhook sau khi tạo ở bước 3. [Danh sách mã ngân hàng VietQR](https://vietqr.app/banks.json)

```dotenv
APP_URL=http://127.0.0.1:8000
SEPAY_BANK_CODE=Vietcombank
SEPAY_ACCOUNT_NUMBER="SO_TAI_KHOAN_CUA_BAN"
SEPAY_ACCOUNT_NAME="TEN CHU TAI KHOAN"
SEPAY_WEBHOOK_API_KEY=
```

Điền `SEPAY_BANK_GATEWAY` nếu tên ngân hàng trong trường `gateway` của SePay khác mã VietQR sau khi bỏ khoảng trắng và dấu phân cách.

Để trống `SEPAY_VIRTUAL_ACCOUNT` khi nhận chuyển khoản trực tiếp. Với VA chính thức, giữ số tài khoản gốc trong `SEPAY_ACCOUNT_NUMBER` và điền số VA vào `SEPAY_VIRTUAL_ACCOUNT`. Với VA theo nội dung chuyển khoản, điền mã như `TKP001` vào `SEPAY_TRANSFER_PREFIX`. Với VietinBank cá nhân hoặc hộ kinh doanh, thêm `SEVQR` vào `SEPAY_TRANSFER_PREFIX`. Nếu có nhiều tiền tố thì đặt trong dấu ngoặc kép và phân tách bằng dấu cách. [Quy tắc tạo VietQR theo ngân hàng](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code#quy-t%E1%BA%AFc-t%E1%BA%A1o-vietqr-theo-ng%C3%A2n-h%C3%A0ng-m%C3%A0-sepay-h%E1%BB%97-tr%E1%BB%A3)

Bật MySQL trong Laragon nếu dự án dùng MySQL. Từ thư mục dự án, mở PowerShell và chạy các lệnh sau. Dùng cùng cổng cho Laravel và ngrok.

```powershell
php artisan config:clear
php artisan route:clear
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

### 2. Mở đường dẫn webhook bằng ngrok

Nếu máy chưa có ngrok, cài qua Microsoft Store hoặc chạy lệnh WinGet bên dưới. Đăng nhập bảng điều khiển ngrok để lấy **Authtoken** và dán vào lệnh cấu hình. [Cài ngrok trên Windows](https://ngrok.com/download/windows)

```powershell
winget install ngrok -s msstore
ngrok config add-authtoken "AUTHTOKEN_NGROK_CUA_BAN"
```

Đặt `APP_DEBUG=false` trong `.env` trước khi mở tunnel và chạy lại `php artisan config:clear` nếu vừa sửa. Để đường dẫn công khai chỉ nhận webhook, lưu nội dung sau thành `ngrok-sepay.yml` trong thư mục chạy lệnh ngrok. [Cấu hình Traffic Policy của ngrok](https://ngrok.com/docs/gateway/traffic-policy/getting-started/agent-endpoints)

```yaml
on_http_request:
  - expressions:
      - "req.method != 'POST' || req.url.path != '/api/webhooks/sepay'"
    actions:
      - type: deny
```

Chạy ngrok ở cửa sổ PowerShell thứ hai và giữ cả Laravel lẫn ngrok hoạt động khi thử. Khách và admin trên máy này mở cửa hàng qua `http://127.0.0.1:8000`. Sao chép URL HTTPS ở dòng **Forwarding** để điền vào SePay.

```powershell
ngrok http 8000 --traffic-policy-file .\resources\ngrok-sepay.yml
```

### 3. Tạo webhook nhận tiền trong SePay

1. Vào **Tích hợp Webhooks → Thêm webhook**. Chọn **Tiền vào**, chọn đúng tài khoản nhận tiền và để định dạng `application/json`.
2. Điền URL HTTPS của ngrok kèm `/api/webhooks/sepay`, ví dụ `https://TEN-MIEN-NGROK/api/webhooks/sepay`. Cập nhật URL trong SePay nếu địa chỉ ngrok đổi.
3. Chọn xác thực **API Key**. Sao chép khóa của webhook vào `SEPAY_WEBHOOK_API_KEY` trong `.env`, chạy `php artisan config:clear` và lưu webhook. Bật gửi lại tự động nếu tùy chọn này có trong giao diện.
4. Giữ bộ lọc theo mã thanh toán và tùy chọn bỏ qua giao dịch thiếu mã ở trạng thái tắt. Đơn cũ dùng nội dung đã cấp, ví dụ `DH001`. Đơn mới có mã riêng như `DH001X0123ABCD`. Laravel đối chiếu toàn bộ mã từ nội dung chuyển khoản hoặc trường `code` của SePay. [Tạo webhook](https://developer.sepay.vn/vi/sepay-webhooks/tao-webhook)

### 4. Kiểm tra đơn 70.000 đ

1. Tạo đơn chuyển khoản có tổng cuối cùng 70.000 đ. Quét QR và kiểm tra ứng dụng ngân hàng hiện đúng số tiền, tài khoản của bạn và mã thanh toán đầy đủ trong nội dung.
2. Để thử qua SePay Test mode trên môi trường thử nghiệm, cấu hình tài khoản mô phỏng và khóa webhook của Test mode, tạo đơn rồi mô phỏng giao dịch tiền vào 70.000 đ với đúng nội dung. Để nhận tiền thật, dùng tài khoản của bạn và webhook ở chế độ Live. [Mô phỏng giao dịch SePay](https://developer.sepay.vn/vi/tien-ich-khac/test-mode/mo-phong-giao-dich)
3. HTTP `201` với `{"success":true}` xác nhận Laravel đã tiếp nhận webhook. Kiểm tra log `SePay payment recorded` và các cột `paid_at`, `sepay_transaction_id` để biết tiền đã được ghi nhận. Log `SePay payment requires review` ghi lý do cần tra soát.
4. Sau khi SePay xác nhận, đơn chuyển sang **Chờ xác nhận**. Admin chọn **Nhận đơn** để bắt đầu chuẩn bị.

### Tra soát và hoàn tiền chuyển khoản

- Nếu tài khoản khách đã bị trừ tiền nhưng cửa hàng chưa nhận được, khách gửi mã giao dịch trong mục **Tài khoản đã bị trừ tiền?** trên trang đơn. Đơn hiển thị **Đang đối soát thanh toán**. Khách liên hệ ngân hàng chuyển tiền để tra soát khoản chuyển chưa ghi có. [Hướng dẫn của NAPAS](https://napas.com.vn/cam-nang-thanh-toan-so)
- Nếu SePay xác nhận tiền đã vào cho đơn bị hủy, đơn chuyển sang **Chờ hoàn tiền**. Khách gửi tài khoản nhận tiền. Admin đối chiếu, hoàn đủ số tiền với nội dung `Hoàn tiền DH…` và ghi nhận mã giao dịch hoàn khi ngân hàng báo thành công.

Với webhook bị bỏ lỡ, có thể gửi lại giao dịch từ nhật ký SePay hoặc lấy ID giao dịch SePay hay mã tham chiếu ngân hàng để tra cứu. Điền `SEPAY_RECONCILIATION_TOKEN` bằng token User API v1 có quyền đọc giao dịch, rồi chạy một trong các lệnh sau với giá trị từ SePay. Lệnh dùng cùng điều kiện kiểm tra với webhook. Cấu hình `SEPAY_RECONCILIATION_ACCOUNT` với tài khoản nhận tiền của cửa hàng để dùng chức năng đối soát hoàn tiền hiện có. [API giao dịch SePay](https://docs.sepay.vn/api-giao-dich.html)

```powershell
php artisan sepay:reconcile 123456789
php artisan sepay:reconcile --reference=MA_THAM_CHIEU_NGAN_HANG
```

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
