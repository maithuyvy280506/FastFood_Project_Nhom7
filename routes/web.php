<?php

use App\Http\Controllers\AdminBannerController;
use App\Http\Controllers\AdminFlashSaleController;
use App\Http\Controllers\AdminPageController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminPromotionController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PromotionController;
use Illuminate\Support\Facades\Route;

// ==================== TRANG CHỦ ====================

Route::view('/', 'welcome');

// ==================== MÓN ĂN ====================

Route::get('/foods', [FoodController::class, 'index']);

Route::get('/foods/{id}', [FoodController::class, 'showDetail']);

// ==================== XÁC THỰC ====================

Route::get('/login', [AuthController::class, 'index'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login']);

Route::post('/register', [AuthController::class, 'register']);

Route::post('/forgot-password/otp', [PasswordResetController::class, 'sendOtp'])
    ->middleware('throttle:12,10,password-otp-send')
    ->name('password.otp');
Route::post('/forgot-password', [PasswordResetController::class, 'reset'])
    ->middleware('throttle:25,10,password-otp-reset')
    ->name('password.update');

Route::get('/logout', [AuthController::class, 'logout']);

// ==================== KHÁCH HÀNG ====================

Route::middleware('customer')->group(function () {

    // -------------------- THÔNG TIN KHÁCH HÀNG --------------------

    Route::post('/customer/update-address', [AuthController::class, 'updateAddress'])
        ->name('customer.update-address');

    Route::get('/profile', [AuthController::class, 'profile'])
        ->name('customer.profile');

    Route::put('/profile', [AuthController::class, 'updateProfile'])
        ->name('customer.profile.update');

    Route::put('/profile/password', [AuthController::class, 'updatePassword'])
        ->name('customer.profile.password.update');

    // -------------------- GIỎ HÀNG --------------------

    // Hiển thị giỏ hàng
    Route::get('/cart', [CartController::class, 'index'])
        ->name('cart.index');

    // Thêm món vào giỏ hàng
    Route::post('/cart/add', [CartController::class, 'add'])
        ->name('cart.add');

    // Đếm số lượng món trong giỏ hàng
    Route::get('/cart/count', [CartController::class, 'count'])
        ->name('cart.count');

    // Áp dụng voucher
    Route::post('/cart/promotion', [CartController::class, 'applyPromotion'])
        ->name('cart.promotion.apply');

    // Xóa tất cả món trong giỏ hàng
    Route::delete('/cart/clear', [CartController::class, 'clear'])
        ->name('cart.clear');

    // Cập nhật số lượng món
    Route::patch('/cart/items/{cart}', [CartController::class, 'update'])
        ->name('cart.update');

    // Xóa từng món trong giỏ hàng
    Route::delete('/cart/items/{cart}', [CartController::class, 'destroy'])
        ->name('cart.destroy');

    // -------------------- THANH TOÁN --------------------

    // Hiển thị trang thanh toán
    Route::get('/cart/checkout', [CartController::class, 'checkout'])
        ->name('cart.checkout');

    // Xác nhận đặt hàng
    Route::post('/cart/checkout', [CartController::class, 'placeOrder'])
        ->name('cart.place-order');

    // -------------------- ĐƠN HÀNG --------------------

    // Danh sách đơn hàng
    Route::get('/orders', [CustomerOrderController::class, 'index'])
        ->name('customer.orders.index');

    // Chi tiết đơn hàng
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])
        ->name('customer.orders.show');

    // Theo dõi trạng thái đơn hàng
    Route::get('/orders/{order}/status', [CustomerOrderController::class, 'status'])
        ->name('customer.orders.status');

    // Khách xác nhận đã nhận món
    Route::post('/orders/{order}/confirm-receipt', [CustomerOrderController::class, 'confirmReceipt'])
        ->name('customer.orders.confirm-receipt');

    // Hủy đơn hàng
    Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])
        ->name('customer.orders.cancel');

    Route::patch('/orders/{order}/refund-account', [CustomerOrderController::class, 'submitRefundAccount'])
        ->name('customer.orders.refund-account');

    Route::patch('/orders/{order}/payment-report', [CustomerOrderController::class, 'reportPayment'])
        ->name('customer.orders.payment-report');

    // -------------------- VOUCHER --------------------

    // Danh sách voucher
    Route::get('/promotions', [PromotionController::class, 'index'])
        ->name('promotions.index');

    // Lưu voucher vào kho voucher cá nhân
    Route::post('/promotions/{promotion}/save', [PromotionController::class, 'store'])
        ->name('promotions.save');
});

// ==================== QUYỀN CHUNG ADMIN VÀ STAFF ====================

Route::middleware('staff')->group(function () {

    // -------------------- QUẢN LÝ MÓN ĂN --------------------

    // Xem, tìm kiếm và lọc món ăn
    Route::get('/admin/products', [AdminProductController::class, 'index'])
        ->name('admin.products.index');

    // Cập nhật trạng thái kinh doanh món ăn
    Route::patch('/admin/products/{product}/status', [AdminProductController::class, 'updateStatus'])
        ->name('admin.products.update-status');

    // -------------------- KHÁCH HÀNG --------------------

    // Xem và tra cứu thông tin khách hàng
    Route::get('/admin/customers', [AdminPageController::class, 'customers'])
        ->name('admin.customers.index');

    // -------------------- BANNER --------------------

    // Xem danh sách banner
    Route::get('/admin/banners', [AdminBannerController::class, 'index'])
        ->name('admin.banners.index');

    // Chỉnh sửa banner
    Route::match(['PATCH', 'PUT'], '/admin/banners/{banner}', [AdminBannerController::class, 'update'])
        ->name('admin.banners.update');

    // -------------------- VOUCHER --------------------

    // Admin và Staff được xem, tìm kiếm và lọc voucher
    Route::get('/admin/promotions', [AdminPromotionController::class, 'index'])
        ->name('admin.promotions.index');

    // -------------------- FLASH SALE --------------------

    // Xem, tìm kiếm và lọc Flash Sale
    Route::get('/admin/flash-sales', [AdminFlashSaleController::class, 'index'])
        ->name('admin.flash-sales.index');

    // -------------------- QUẢN LÝ ĐƠN HÀNG --------------------

    // Danh sách đơn hàng
    Route::get('/admin/orders', [AdminPageController::class, 'orders'])
        ->name('admin.orders.index');

    Route::get('/admin/orders/changes', [AdminPageController::class, 'orderChanges'])
        ->name('admin.orders.changes');

    // Xem chi tiết đơn hàng
    Route::get('/admin/orders/{id}', [AdminPageController::class, 'showOrder'])
        ->name('admin.orders.show');

    // Cập nhật trạng thái đơn hàng
    Route::match(['PATCH', 'POST'], '/admin/orders/{order}/status', [AdminPageController::class, 'updateOrderStatus'])
        ->name('admin.orders.update-status');
});

// ==================== QUYỀN RIÊNG ADMIN ====================

Route::middleware('admin')->group(function () {
    Route::patch('/admin/orders/{order}/refund', [AdminPageController::class, 'confirmRefund'])
        ->name('admin.orders.confirm-refund');

    // -------------------- QUẢN LÝ MÓN ĂN --------------------

    // Thêm, sửa và xóa món ăn
    Route::resource('admin/products', AdminProductController::class)
        ->except(['show', 'index'])
        ->names('admin.products');

    // -------------------- QUẢN LÝ FLASH SALE --------------------

    // Thiết lập chương trình Flash Sale
    Route::post('/admin/flash-sales', [AdminFlashSaleController::class, 'store'])
        ->name('admin.flash-sales.store');

    // -------------------- QUẢN LÝ BANNER --------------------

    // Thêm banner
    Route::post('/admin/banners', [AdminBannerController::class, 'store'])
        ->name('admin.banners.store');

    // Xóa banner
    Route::delete('/admin/banners/{banner}', [AdminBannerController::class, 'destroy'])
        ->name('admin.banners.destroy');

    // -------------------- QUẢN LÝ VOUCHER --------------------

    // Thêm và chỉnh sửa voucher
    // Không khai báo Route destroy để ngăn xóa voucher
    Route::resource('admin/promotions', AdminPromotionController::class)
        ->except(['show', 'index', 'destroy'])
        ->names('admin.promotions');

    // Kích hoạt hoặc vô hiệu hóa voucher
    Route::patch('/admin/promotions/{promotion}/status', [AdminPromotionController::class, 'updateStatus'])
        ->name('admin.promotions.status');

    // -------------------- DASHBOARD --------------------

    // Trang tổng quan
    Route::get('/admin/dashboard', [AdminPageController::class, 'dashboard'])
        ->name('admin.dashboard');

    // Thống kê doanh thu và đơn hàng
    Route::get('/admin/dashboard/stats', [AdminPageController::class, 'dashboardStats'])
        ->name('admin.dashboard.stats');

    Route::get('/admin/dashboard/events-auth', fn () => response()->noContent())
        ->name('admin.dashboard.events-auth');

    // -------------------- QUẢN LÝ KHÁCH HÀNG --------------------

    // Khóa hoặc mở khóa tài khoản khách hàng
    Route::post('/admin/customers/{id}/toggle-status', [AdminPageController::class, 'toggleCustomerStatus'])
        ->name('admin.customers.toggle-status');

    // -------------------- QUẢN LÝ TÀI KHOẢN --------------------

    // Danh sách tài khoản
    Route::get('/admin/users', [AdminUserController::class, 'index'])
        ->name('admin.users.index');

    // Giao diện thêm tài khoản
    Route::get('/admin/users/create', [AdminUserController::class, 'create'])
        ->name('admin.users.create');

    // Giao diện chỉnh sửa tài khoản
    Route::get('/admin/users/{id}/edit', [AdminUserController::class, 'edit'])
        ->name('admin.users.edit');

    // Cập nhật thông tin tài khoản
    Route::match(['PATCH', 'PUT'], '/admin/users/{id}', [AdminUserController::class, 'update'])
        ->name('admin.users.update');

    // Lưu tài khoản mới
    Route::post('/admin/users', [AdminUserController::class, 'store'])
        ->name('admin.users.store');

    // Khóa hoặc mở khóa tài khoản
    Route::post('/admin/users/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])
        ->name('admin.users.toggle-status');
});
