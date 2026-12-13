@extends('layouts.app')

@section('content')
@php
    $title = "Danh sách món ăn";

    // Kiểm tra quyền Admin
    $currentRole = session('user_role', '');
    $isPrivileged = in_array((int) $currentRole, [1, 2], true);

    // Đọc đường dẫn gốc từ DB, không dùng URL đã ghép trong FoodController.
    $banners = \App\Models\Banner::query()
        ->where('status', 1)->orderByDesc('id_banner')->pluck('image')
        ->map(function ($image) {
            $image = trim(str_replace('\\', '/', (string) $image));
            if ($image === '') return null;
            if (preg_match('~^https?://~i', $image)) return $image;
            $image = ltrim($image, '/');
            foreach (['storage/app/public/', 'public/storage/', 'storage/', 'public/'] as $prefix) {
                if (str_starts_with($image, $prefix)) {
                    $image = substr($image, strlen($prefix));
                    break;
                }
            }
            if (str_contains($image, '..') || $image === '') return null;
            $path = implode('/', array_map('rawurlencode', explode('/', $image)));
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($image)) {
                return '/storage/'.$path;
            }
            if (is_file(public_path($image))) return '/'.$path;
            return '/storage/'.$path;
        })->filter()->values()->all();
    $totalBanners = count($banners);
    $trackWidth = ($totalBanners * 100) . "%";
    $slideWidth = $totalBanners > 0 ? (100.0 / $totalBanners) . "%" : "0%";

    // Dữ liệu Flash Sale
    $flashSaleFoods = collect($flashSaleFoods ?? []);
    $flashSaleEndTime = $flashSaleEndTime ?? null;
    $nextFlashSaleStartTime = $nextFlashSaleStartTime ?? null;

    // Xử lý đường dẫn ảnh món ăn
    $getFoodImage = function ($image) {
        $image = trim((string) $image);
        if ($image === '') {
            return null;
        }

        $image = str_replace('\\', '/', $image);

        // Ảnh lấy từ Internet
        if (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://'])) {
            return $image;
        }

        $image = ltrim($image, '/');

        // Chuẩn hóa đường dẫn ảnh trong Storage
        if (\Illuminate\Support\Str::startsWith($image, 'storage/app/public/')) {
            $image = \Illuminate\Support\Str::after($image, 'storage/app/public/');
            return asset('storage/'.$image);
        }

        if (\Illuminate\Support\Str::startsWith($image, 'public/storage/')) {
            $image = \Illuminate\Support\Str::after($image, 'public/storage/');
            return asset('storage/'.$image);
        }

        if (\Illuminate\Support\Str::startsWith($image, 'storage/')) {
            return asset($image);
        }

        if (\Illuminate\Support\Str::startsWith($image, 'public/')) {
            return asset(\Illuminate\Support\Str::after($image, 'public/'));
        }

        // Ảnh nằm trong thư mục public
        if (is_file(public_path($image))) {
            return asset($image);
        }

        // Ảnh upload từ máy tính vào Storage
        return asset('storage/'.$image);
    };
@endphp

<style>
    /* ==================== BANNER ==================== */
    .banner-wrapper {
        position: relative;
        width: 100%;
        margin-bottom: 20px;
    }
    .banner-slider-container {
        position: relative;
        width: 100%;
        height: 220px;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,.06);
        background: #fff;
        border: 1px solid #ffe8d6;
    }
    .banner-grid-2 {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 20px;
        width: 100%;
    }
    .slider-track {
        display: flex;
        height: 100%;
        transition: transform .5s cubic-bezier(.25,1,.5,1);
    }
    .slide-item {
        height: 100%;
        object-fit: cover;
        flex-shrink: 0;
        display: block;
    }
    .global-slider-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: #e74c3c;
        color: #fff;
        border: none;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        cursor: pointer;
        font-size: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: .3s;
        z-index: 10;
        box-shadow: 0 3px 8px rgba(231,76,60,.4);
    }
    .global-slider-btn:disabled {
        display: none;
    }
    .global-slider-btn:hover {
        background: #c0392b;
    }
    .global-btn-prev {
        left: 10px;
    }
    .global-btn-next {
        right: 10px;
    }

    /* ==================== DANH SÁCH MÓN ĂN ==================== */
    .food-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill,minmax(240px,1fr));
        gap: 20px;
        padding-top: 15px;
        margin-bottom: 30px;
    }
    .food-card {
        position: relative;
        display: flex;
        flex-direction: column;
        min-width: 0;
        height: 100%;
        background: #fff;
        border-radius: 8px;
        border: 1px solid #eee;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        overflow: hidden;
        transition: box-shadow .2s, transform .2s;
    }
    .food-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 15px rgba(0,0,0,.1);
    }

    /* ==================== HÌNH ẢNH MÓN ĂN ==================== */
    .food-image-link {
        position: relative;
        display: block;
        width: 100%;
        height: 170px;
        flex-shrink: 0;
        background: #f1f3f5;
        overflow: hidden;
        text-decoration: none;
    }
    .food-img {
        position: relative;
        z-index: 1;
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        background: #fff;
        transition: transform .3s;
    }
    .food-img[hidden] {
        display: none !important;
    }
    .food-image-link:hover .food-img {
        transform: scale(1.04);
    }
    .food-image-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
        color: #94a3b8;
        font-size: 12px;
    }
    .food-image-placeholder i {
        font-size: 35px;
        color: #cbd5e1;
    }

    /* ==================== THÔNG TIN MÓN ĂN ==================== */
    .food-info {
        padding: 15px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    .food-name {
        font-size: var(--ff-font-text);
        font-weight: bold;
        line-height: 1.5;
        margin-bottom: 5px;
        color: #2f3542;
    }
    .food-name a {
        color: #2f3542;
        text-decoration: none;
    }
    .food-name a:hover {
        color: #d65c43;
    }
    .food-desc {
        font-size: var(--ff-font-small);
        color: #747d8c;
        margin-bottom: 12px;
        min-height: 36px;
        flex: 1;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.4;
    }
    .price-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: auto;
    }
    .food-price {
        color: #d65c43;
        font-weight: bold;
        font-size: var(--ff-font-price);
        white-space: nowrap;
    }
    .old-price {
        display: block;
        text-decoration: line-through;
        color: #a4b0be;
        font-size: var(--ff-font-small);
        line-height: 1.4;
    }
    .btn-add {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 33px;
        min-height: 31px;
        background: linear-gradient(90deg,#d65c43,#f1a04b);
        color: #fff;
        border: none;
        padding: 6px 12px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 13px;
        font-weight: bold;
        transition: .2s;
    }
    .btn-add:hover:not(:disabled) {
        opacity: .9;
        transform: translateY(-1px);
    }
    .btn-add:disabled {
        background: #ccc;
        cursor: not-allowed;
    }

    /* ==================== TIÊU ĐỀ DANH SÁCH ==================== */
    .section-title-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(90deg,#d65c43,#f1a04b);
        color: #fff;
        padding: 14px 20px;
        border-radius: 9px;
        margin: 30px 0 15px;
        font-size: var(--ff-font-heading);
        font-weight: bold;
        text-transform: uppercase;
        box-shadow: 0 4px 12px rgba(214,92,67,.2);
    }

    /* ==================== FLASH SALE ==================== */
    .badge-flashsale {
        position: absolute;
        top: 10px;
        right: 10px;
        background: #ffa502;
        color: #fff;
        padding: 4px 9px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: bold;
        z-index: 2;
        box-shadow: 0 2px 5px rgba(0,0,0,.15);
    }
    .countdown-timer {
        display: flex;
        gap: 6px;
        align-items: center;
        font-size: 13px;
        font-weight: normal;
    }
    .countdown-box {
        background: #fff;
        color: #d65c43;
        min-width: 28px;
        padding: 3px 7px;
        border-radius: 5px;
        font-family: monospace;
        font-size: 14px;
        font-weight: bold;
        text-align: center;
    }
    .flash-sale-title {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* ==================== DANH SÁCH TRỐNG ==================== */
    .food-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 45px 20px;
        color: #747d8c;
        background: #fff;
        border: 1px solid #eee;
        border-radius: 10px;
    }
    .food-empty i {
        font-size: 30px;
        margin-bottom: 12px;
        color: #d65c43;
    }
    .food-empty p {
        margin: 0;
        font-size: var(--ff-font-text);
    }

    /* ==================== GIỎ HÀNG CỐ ĐỊNH ==================== */
    .floating-cart {
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 960;
    }
    .floating-cart-button {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg,#e74c3c,#ff9f43);
        color: #fff;
        border-radius: 50%;
        box-shadow: 0 4px 15px rgba(231,76,60,.4);
        text-decoration: none;
        font-size: 24px;
        transition: .2s;
    }
    .floating-cart-button:hover {
        color: #fff;
        transform: translateY(-3px);
    }
    #foodCartCountBadge {
        position: absolute;
        top: 5px;
        right: 5px;
        background: #2f3542;
        color: #fff;
        font-size: 11px;
        font-weight: bold;
        min-width: 20px;
        height: 20px;
        padding: 0 3px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #fff;
    }

    /* ==================== RESPONSIVE ==================== */
    @media (max-width: 768px) {
        .banner-grid-2 {
            gap: 10px;
        }
        .banner-slider-container {
            height: 160px;
        }
        .food-grid {
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: 12px;
        }
        .food-image-link {
            height: 140px;
        }
        .food-img {
            height: 100%;
        }
        .section-title-bar {
            flex-wrap: wrap;
            gap: 10px;
        }
        .food-info {
            padding: 10px;
        }
        .price-row {
            flex-wrap: wrap;
            gap: 6px;
        }
        .btn-add {
            min-width: 44px;
            min-height: 44px;
        }
    }
    @media (max-width: 480px) {
        .banner-wrapper {
            margin-bottom: 14px;
        }
        .banner-grid-2 {
            grid-template-columns: minmax(0, 1fr);
        }
        .banner-grid-2 .banner-slider-container + .banner-slider-container {
            display: none;
        }
        .banner-slider-container {
            height: auto;
            aspect-ratio: 2 / 1;
        }
        .food-grid {
            gap: 10px;
            padding-top: 10px;
            margin-bottom: 20px;
        }
        .food-image-link {
            height: auto;
            aspect-ratio: 4 / 3;
        }
        .food-name {
            font-size: var(--ff-font-text);
        }
        .food-price {
            font-size: var(--ff-font-price);
        }
        .food-desc {
            font-size: var(--ff-font-small);
        }
        .price-row .btn-add {
            margin-left: auto;
        }
        .global-slider-btn {
            width: 44px;
            height: 44px;
            font-size: 14px;
        }
        .floating-cart {
            bottom: max(12px, env(safe-area-inset-bottom));
            right: 12px;
        }
        .floating-cart-button {
            width: 52px;
            height: 52px;
            font-size: 21px;
        }
    }
    /* Mobile: thu gọn thanh tiêu đề và khoảng cách trang chủ */
    @media (max-width: 600px) {
        .banner-wrapper { margin-bottom: 12px; }
        .global-slider-btn { width: 36px; height: 36px; font-size: 13px; }
        .global-btn-prev { left: 7px; }
        .global-btn-next { right: 7px; }
        .section-title-bar { min-height: 36px; padding: 8px 12px; margin: 14px 0 8px; font-size: 14px; border-radius: 7px; gap: 6px; }
        .food-grid { padding-top: 5px; margin-bottom: 14px; }
        .countdown-timer { font-size: 11px; gap: 3px; flex-wrap: wrap; }
        .countdown-box { min-width: 22px; padding: 2px 4px; font-size: 12px; }
    }
</style>

<!-- ==================== BANNER ==================== -->
@if($totalBanners > 0)
    <div class="banner-wrapper">
        <button type="button" class="global-slider-btn global-btn-prev"
                aria-label="Banner trước" @disabled($totalBanners <= 1)>
            <i class="fa-solid fa-chevron-left"></i>
        </button>

        <div class="banner-grid-2" @if($totalBanners === 1) style="grid-template-columns: minmax(0, 1fr);" @endif>
            <div class="banner-slider-container">
                <div class="slider-track" id="sliderTrack1" data-banner-count="{{ $totalBanners }}" style="width: {{ $trackWidth }};">
                    @foreach($banners as $banner)
                        <img src="{{ $banner }}" class="slide-item" style="width: {{ $slideWidth }};" alt="Banner khuyến mãi">
                    @endforeach
                </div>
            </div>
            @if($totalBanners > 1)
            <div class="banner-slider-container">
                <div class="slider-track" id="sliderTrack2" data-banner-count="{{ $totalBanners }}" style="width: {{ $trackWidth }};">
                    @foreach($banners as $index => $banner)
                        @php
                            $nextBanner = $banners[($index + 1) % $totalBanners];
                        @endphp
                        <img src="{{ $nextBanner }}" class="slide-item" style="width: {{ $slideWidth }};" alt="Banner khuyến mãi">
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <button type="button" class="global-slider-btn global-btn-next"
                aria-label="Banner tiếp theo" @disabled($totalBanners <= 1)>
            <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>

    <script>
        document.querySelectorAll('.banner-wrapper .slider-track').forEach(function (track) {
            const count = Number(track.dataset.bannerCount) || 1;
            track.style.width = (count * 100) + '%';

            track.querySelectorAll('.slide-item').forEach(function (slide) {
                slide.style.width = (100 / count) + '%';
            });
        });
    </script>
@endif

<!-- ==================== KHU VỰC CẬP NHẬT AJAX ==================== -->
<div id="foodContent"
     data-is-admin="{{ $isPrivileged ? '1' : '0' }}"
     data-cart-count-url="{{ route('cart.count', [], false) }}"
     data-cart-add-url="{{ route('cart.add', [], false) }}"
     data-csrf-token="{{ csrf_token() }}"
     data-server-time="{{ now()->getTimestamp() * 1000 }}"
     data-sale-end="{{ $flashSaleEndTime }}"
     data-next-sale-start="{{ $nextFlashSaleStartTime }}">

    <!-- ==================== FLASH SALE ==================== -->
    @if($flashSaleFoods->isNotEmpty())
        <section id="flashSaleSection">
            <div class="section-title-bar">
                <div class="flash-sale-title">
                    <i class="fa-solid fa-bolt"></i> FLASH SALE
                </div>
                <div class="countdown-timer" data-end="{{ $flashSaleEndTime }}">
                    <span>Kết thúc sau:</span>
                    <span class="countdown-box" id="hours">00</span> :
                    <span class="countdown-box" id="minutes">00</span> :
                    <span class="countdown-box" id="seconds">00</span>
                </div>
            </div>

            <div class="food-grid">
                @foreach($flashSaleFoods as $item)
                    @php
                        $imageUrl = $getFoodImage($item->image);
                    @endphp
                    <div class="food-card">
                        <span class="badge-flashsale">
                            <i class="fa-solid fa-bolt"></i> Flash Sale
                            @if((int) $item->flash_sale_type === 1)
                                -{{ $item->flash_sale_value }}%
                            @elseif((int) $item->flash_sale_type === 2)
                                -{{ number_format($item->flash_sale_value, 0, ',', '.') }}đ
                            @endif
                        </span>

                        <!-- ẢNH MÓN FLASH SALE -->
                        <a href="{{ url('/foods/'.$item->id_product) }}" class="food-image-link">
                            <div class="food-image-placeholder">
                                <i class="fa-solid fa-utensils"></i>
                                <span>Chưa có hình ảnh</span>
                            </div>
                            @if($imageUrl)
                                <img src="{{ $imageUrl }}"
                                     alt="{{ $item->name }}"
                                     class="food-img"
                                     loading="lazy"
                                     onerror="this.hidden=true;">
                            @endif
                        </a>

                        <div class="food-info">
                            <div class="food-name">
                                <a href="{{ url('/foods/'.$item->id_product) }}">
                                    {{ $item->name }}
                                </a>
                            </div>
                            <div class="food-desc">
                                {{ $item->description ?: 'Đang cập nhật mô tả món ăn...' }}
                            </div>
                            <div class="price-row">
                                <div>
                                    <span class="old-price">
                                        {{ number_format($item->price, 0, ',', '.') }}đ
                                    </span>
                                    <span class="food-price">
                                        {{ number_format($item->currentPrice(), 0, ',', '.') }}đ
                                    </span>
                                </div>
                                @if(! $isPrivileged && $item->is_active)
                                    <button type="button" class="btn-add btn-add-quick"
                                            data-foodid="{{ $item->id_product }}"
                                            title="Thêm vào giỏ hàng">
                                        <strong>+</strong>
                                    </button>
                                @elseif(! $isPrivileged)
                                    <button class="btn-add" disabled>Hết hàng</button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- ==================== TẤT CẢ MÓN ĂN ==================== -->
    <div class="section-title-bar">
        <div>Tất cả món ăn</div>
    </div>

    <div class="food-grid" id="allFoodsGrid">
        @forelse($foods ?? [] as $item)
            @php
                $imageUrl = $getFoodImage($item->image);
                $isFlashSale = $item->isFlashSaleActive();
            @endphp
            <div class="food-card">
                @if($isFlashSale)
                    <span class="badge-flashsale">
                        <i class="fa-solid fa-bolt"></i>
                        @if((int) $item->flash_sale_type === 1)
                            -{{ $item->flash_sale_value }}%
                        @elseif((int) $item->flash_sale_type === 2)
                            -{{ number_format($item->flash_sale_value, 0, ',', '.') }}đ
                        @endif
                    </span>
                @endif

                <!-- ẢNH MÓN ĂN -->
                <a href="{{ url('/foods/'.$item->id_product) }}" class="food-image-link">
                    <div class="food-image-placeholder">
                        <i class="fa-solid fa-utensils"></i>
                        <span>Chưa có hình ảnh</span>
                    </div>
                    @if($imageUrl)
                        <img src="{{ $imageUrl }}"
                             alt="{{ $item->name }}"
                             class="food-img"
                             loading="lazy"
                             onerror="this.hidden=true;">
                    @endif
                </a>

                <div class="food-info">
                    <div class="food-name">
                        <a href="{{ url('/foods/'.$item->id_product) }}">
                            {{ $item->name }}
                        </a>
                    </div>
                    <div class="food-desc">
                        {{ $item->description ?: 'Đang cập nhật mô tả món ăn...' }}
                    </div>
                    <div class="price-row">
                        <div>
                            @if($isFlashSale)
                                <span class="old-price">
                                    {{ number_format($item->price, 0, ',', '.') }}đ
                                </span>
                            @endif
                            <span class="food-price">
                                {{ number_format($item->currentPrice(), 0, ',', '.') }}đ
                            </span>
                        </div>
                        @if($item->is_active)
                            <button type="button" class="btn-add btn-add-quick"
                                    data-foodid="{{ $item->id_product }}"
                                    title="Thêm vào giỏ hàng">
                                <strong>+</strong>
                            </button>
                        @else
                            <button class="btn-add" disabled>Hết hàng</button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="food-empty">
                <i class="fa-solid fa-utensils"></i>
                <p>Không tìm thấy món ăn phù hợp.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- ==================== GIỎ HÀNG CỐ ĐỊNH ==================== -->
@if(! $isPrivileged)
<div class="floating-cart">
    <a href="{{ url('/cart') }}"
       onclick="checkAdminAndGoToCart(this.href); return false;"
       class="floating-cart-button"
       title="Xem giỏ hàng">
        <i class="fa-solid fa-cart-shopping"></i>
        <span id="foodCartCountBadge" aria-live="polite">0</span>
    </a>
</div>
@endif

<script>
    const foodPage = document.getElementById('foodContent');
    var isAdminUser = foodPage.dataset.isAdmin === '1';

    // ==================== XỬ LÝ BANNER ====================
    document.addEventListener('DOMContentLoaded', function () {
        const wrapper = document.querySelector('.banner-wrapper');
        if (!wrapper) return;

        const tracks = wrapper.querySelectorAll('.slider-track');
        const prev = wrapper.querySelector('.global-btn-prev');
        const next = wrapper.querySelector('.global-btn-next');
        const total = tracks[0]?.children.length || 0;
        let current = 0;
        let timer;

        if (total <= 1) return;

        function updatePosition() {
            tracks.forEach(function (track) {
                track.style.transform = `translateX(${-current * 100 / total}%)`;
            });
        }

        function move(direction) {
            current = (current + direction + total) % total;
            updatePosition();
        }

        function startAutoSlide() {
            clearInterval(timer);
            timer = setInterval(function () {
                move(1);
            }, 5000);
        }

        prev.addEventListener('click', function () {
            move(-1);
            startAutoSlide();
        });

        next.addEventListener('click', function () {
            move(1);
            startAutoSlide();
        });

        updatePosition();
        startAutoSlide();
    });

    // ==================== KIỂM TRA QUYỀN ADMIN ====================
    function checkAdminAndGoToCart(cartUrl) {
        if (isAdminUser) {
            showSiteToast(
                "Vui lòng đăng nhập tài khoản khách hàng để thực hiện.",
                'info'
            );
            return;
        }
        window.location.href = cartUrl;
    }

    // ==================== ĐỒNG BỘ GIỎ HÀNG ====================
    let cartCountVersion = 0;
    let cartQueue = Promise.resolve();
    let pendingCartAdds = 0;

    function notifyCart(message, type = 'success') {
        if (typeof showSiteToast === 'function') {
            showSiteToast(message, type);
        } else {
            console.info(message);
        }
    }

    function updateCartBadge(data) {
        const value = data?.totalCount ?? data?.cartCount;
        if (value === null || value === undefined || value === '') return false;
        const count = Number(value);
        if (!Number.isInteger(count) || count < 0) return false;
        const badge = document.getElementById('foodCartCountBadge');
        if (badge) badge.textContent = String(count);
        return true;
    }

    async function cartRequest(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...options.headers
            }
        });
        if (response.redirected) {
            throw new Error('Vui lòng đăng nhập tài khoản khách hàng.');
        }
        const contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
            throw new Error('Server không trả về JSON. HTTP ' + response.status);
        }
        const data = await response.json();
        if (!response.ok || data.success !== true) {
            throw new Error(data.message || 'Không thể xử lý giỏ hàng.');
        }
        return data;
    }

    async function refreshCartCount() {
        if (isAdminUser || pendingCartAdds > 0) return;
        const version = ++cartCountVersion;
        try {
            const data = await cartRequest(foodPage.dataset.cartCountUrl);
            if (version === cartCountVersion && pendingCartAdds === 0) {
                if (!updateCartBadge(data)) {
                    console.warn('Phản hồi cart/count thiếu tổng số lượng hợp lệ.');
                }
            }
        } catch (error) {
            console.error('Lỗi đồng bộ giỏ hàng:', error);
        }
    }

    // Dùng sự kiện ủy quyền để nút + vẫn hoạt động sau khi Flash Sale cập nhật HTML.
    document.addEventListener('click', function (event) {
        const button = event.target.closest('.btn-add-quick');
        if (!button || !foodPage.contains(button)) return;
        event.preventDefault();
        if (isAdminUser) {
            notifyCart('Vui lòng đăng nhập tài khoản khách hàng để thực hiện.', 'info');
            return;
        }
        if (button.disabled) return;
        const foodId = button.dataset.foodid;
        if (!foodId) return;
        button.disabled = true;
        pendingCartAdds++;
        cartCountVersion++;

        // Gửi lần lượt để phản hồi thêm món không ghi đè lẫn nhau.
        cartQueue = cartQueue.then(async function () {
            try {
                const data = await cartRequest(foodPage.dataset.cartAddUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': foodPage.dataset.csrfToken
                    },
                    body: JSON.stringify({ food_id: Number(foodId), quantity: 1 })
                });
                updateCartBadge(data);
                notifyCart(data.message || 'Đã thêm món vào giỏ hàng!');
            } catch (error) {
                console.error('Lỗi thêm món:', error);
                notifyCart(error.message || 'Vui lòng kiểm tra lại giỏ hàng.', 'error');
            } finally {
                button.disabled = false;
                pendingCartAdds--;
                if (pendingCartAdds === 0) await refreshCartCount();
            }
        });
    });

    document.addEventListener('DOMContentLoaded', refreshCartCount);
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) refreshCartCount();
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) refreshCartCount();
    });

    // ==================== XỬ LÝ FLASH SALE TỰ ĐỘNG ====================
    document.addEventListener('DOMContentLoaded', function () {
        const foodContent = document.getElementById('foodContent');
        if (!foodContent) return;

        let isRefreshing = false;
        let lastRefreshTime = 0;
        let serverOffset = 0;
        let saleEndTime = null;
        let nextSaleStartTime = null;

        // Đồng bộ thời gian server
        function syncServerTime() {
            const serverTime = Number(foodContent.dataset.serverTime);
            if (Number.isFinite(serverTime) && serverTime > 0) {
                serverOffset = serverTime - Date.now();
            }
        }

        function getServerTime() {
            return Date.now() + serverOffset;
        }

        // Chuyển đổi thời gian
        function parseDateTime(value) {
            if (!value) return null;
            const timestamp = Date.parse(value);
            return Number.isFinite(timestamp) ? timestamp : null;
        }

        function readFlashSaleTimes() {
            saleEndTime = parseDateTime(foodContent.dataset.saleEnd);
            nextSaleStartTime = parseDateTime(foodContent.dataset.nextSaleStart);
        }

        // Kiểm tra nội dung thay đổi
        function getContentSignature(element) {
            const clone = element.cloneNode(true);

            clone.querySelectorAll('.countdown-box').forEach(function (box) {
                box.textContent = '00';
            });

            // Không coi trạng thái ảnh lỗi là thay đổi dữ liệu
            clone.querySelectorAll('.food-img').forEach(function (image) {
                image.removeAttribute('hidden');
            });

            return clone.innerHTML.trim();
        }

        let currentSignature = getContentSignature(foodContent);

        // Cập nhật Flash Sale và danh sách món ăn từ server
        async function refreshFlashSale() {
            if (isRefreshing) return;
            if (Date.now() - lastRefreshTime < 2000) return;

            isRefreshing = true;
            lastRefreshTime = Date.now();

            try {
                const response = await fetch(window.location.href, {
                    method: 'GET',
                    headers: {
                        'Accept': 'text/html'
                    },
                    credentials: 'same-origin',
                    cache: 'no-store'
                });

                if (!response.ok) {
                    throw new Error('Không thể cập nhật dữ liệu món ăn.');
                }

                const html = await response.text();
                const parser = new DOMParser();
                const newDocument = parser.parseFromString(html, 'text/html');
                const newFoodContent = newDocument.getElementById('foodContent');

                if (!newFoodContent) return;

                const newSignature = getContentSignature(newFoodContent);

                // Chỉ thay đổi giao diện khi dữ liệu thay đổi
                if (newSignature !== currentSignature) {
                    foodContent.innerHTML = newFoodContent.innerHTML;
                    currentSignature = newSignature;
                }

                // Cập nhật thời gian và lịch Flash Sale
                foodContent.dataset.serverTime =
                    newFoodContent.dataset.serverTime || '';

                foodContent.dataset.saleEnd =
                    newFoodContent.dataset.saleEnd || '';

                foodContent.dataset.nextSaleStart =
                    newFoodContent.dataset.nextSaleStart || '';

                syncServerTime();
                readFlashSaleTimes();
                updateCountdown();
            } catch (error) {
                console.error('Lỗi cập nhật Flash Sale:', error);
            } finally {
                isRefreshing = false;
            }
        }

        // ==================== ĐỒNG HỒ ĐẾM NGƯỢC ====================
        function updateCountdown() {
            const now = getServerTime();

            // Flash Sale mới đến giờ bắt đầu
            if (nextSaleStartTime !== null && now >= nextSaleStartTime) {
                refreshFlashSale();
            }

            if (saleEndTime === null) return;

            const countdown = document.querySelector('.countdown-timer[data-end]');
            if (!countdown) return;

            const hoursElement = document.getElementById('hours');
            const minutesElement = document.getElementById('minutes');
            const secondsElement = document.getElementById('seconds');

            if (!hoursElement || !minutesElement || !secondsElement) return;

            const remainingTime = saleEndTime - now;

            // Flash Sale đã kết thúc
            if (remainingTime <= 0) {
                hoursElement.textContent = '00';
                minutesElement.textContent = '00';
                secondsElement.textContent = '00';
                refreshFlashSale();
                return;
            }

            const remainingSeconds = Math.ceil(remainingTime / 1000);
            const hours = Math.floor(remainingSeconds / 3600);
            const minutes = Math.floor((remainingSeconds % 3600) / 60);
            const seconds = remainingSeconds % 60;

            hoursElement.textContent = String(hours).padStart(2, '0');
            minutesElement.textContent = String(minutes).padStart(2, '0');
            secondsElement.textContent = String(seconds).padStart(2, '0');
        }

        // ==================== KHỞI TẠO ====================
        syncServerTime();
        readFlashSaleTimes();
        updateCountdown();

        // Cập nhật đồng hồ mỗi giây
        window.setInterval(function () {
            updateCountdown();
        }, 1000);

        // Cập nhật dữ liệu mỗi 15 giây
        window.setInterval(function () {
            refreshFlashSale();
        }, 15000);

        // Cập nhật khi người dùng quay lại tab
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                refreshFlashSale();
            }
        });
    });
</script>
@endsection
