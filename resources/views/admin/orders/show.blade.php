@extends('layouts.app')

@section('content')
@php
    $title = 'Chi tiết đơn hàng';

    $isFinalStatus = in_array((int) $order->status, [
        \App\Models\Order::STATUS_DELIVERED,
        \App\Models\Order::STATUS_CANCELLED,
    ], true);

    $orderStatuses = [
        \App\Models\Order::STATUS_PENDING => 'Chờ xác nhận',
        \App\Models\Order::STATUS_PREPARING => 'Đang chuẩn bị',
        \App\Models\Order::STATUS_DELIVERING => 'Đang giao',
        \App\Models\Order::STATUS_DELIVERED => 'Đã giao',
        \App\Models\Order::STATUS_CANCELLED => 'Đã hủy',
    ];

    // Xử lý đường dẫn ảnh
    $getImageUrl = function ($image) {
        $image = trim((string) $image);
        if ($image === '') return null;

        $image = str_replace('\\', '/', $image);

        if (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://'])) {
            return $image;
        }

        $image = ltrim($image, '/');

        if (\Illuminate\Support\Str::startsWith($image, 'storage/app/public/')) {
            return asset('storage/'.\Illuminate\Support\Str::after($image, 'storage/app/public/'));
        }

        if (\Illuminate\Support\Str::startsWith($image, 'public/')) {
            return asset(\Illuminate\Support\Str::after($image, 'public/'));
        }

        if (\Illuminate\Support\Str::startsWith($image, 'storage/')) {
            return asset($image);
        }

        if (is_file(public_path($image))) {
            return asset($image);
        }

        return asset('storage/'.$image);
    };
@endphp

<style>
    /* CẤU HÌNH CHUNG */
    .od-page {
        --od-primary: #d65c43;
        --od-text: #293548;
        --od-muted: #8490a3;
        --od-border: #e7eaf0;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 13px;
        color: var(--od-text);
        line-height: 1.6;
    }
    .od-page *, .od-page *::before, .od-page *::after {
        box-sizing: border-box;
    }
    .od-page button, .od-page select {
        font-family: inherit;
    }

    /* TIÊU ĐỀ */
    .od-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 20px 24px;
        margin-bottom: 20px;
        background: #fff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
    }
    .od-header h1 {
        margin: 0;
        font-size: 21px;
        font-weight: 700;
        line-height: 1.4;
    }
    .od-order-code {
        color: var(--od-primary);
    }
    .od-back-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 15px;
        background: #fff;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: .2s;
    }
    .od-back-button:hover {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--od-primary);
        text-decoration: none;
    }

    /* THÔNG BÁO */
    .od-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 13px 16px;
        margin-bottom: 15px;
        border-radius: 8px;
        font-size: 13px;
    }
    .od-alert-success {
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }
    .od-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    /* BỐ CỤC CHI TIẾT */
    .od-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(280px, 1fr);
        align-items: start;
        gap: 20px;
        width: 100%;
    }
    .od-aside {
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-width: 0;
    }
    .od-panel {
        width: 100%;
        min-width: 0;
        background: #fff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
        overflow: hidden;
    }
    .od-panel-heading {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 18px 20px;
        border-bottom: 1px solid var(--od-border);
    }
    .od-panel-heading i {
        color: var(--od-primary);
        font-size: 16px;
    }
    .od-panel-heading h2 {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: var(--od-text);
    }

    /* BẢNG MÓN ĂN */
    .od-table-scroll {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }
    .od-table {
        width: 100%;
        min-width: 470px;
        table-layout: fixed;
        border-collapse: collapse;
    }
    .od-table thead {
        background: #f8fafc;
    }
    .od-table th {
        padding: 13px 10px;
        border-bottom: 1px solid var(--od-border);
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        text-align: left;
    }
    .od-table td {
        padding: 16px 10px;
        border-bottom: 1px solid #eef0f4;
        vertical-align: top;
        font-size: 12px;
        overflow-wrap: anywhere;
    }
    .od-table tbody tr:hover {
        background: #fffaf7;
    }
    .od-table tbody tr:last-child td {
        border-bottom: none;
    }
    .od-table th:nth-child(1) {
        width: 52%;
    }
    .od-table th:nth-child(2) {
        width: 12%;
    }
    .od-table th:nth-child(3) {
        width: 17%;
    }
    .od-table th:nth-child(4) {
        width: 19%;
    }
    .od-center {
        text-align: center !important;
    }
    .od-right {
        text-align: right !important;
    }

    /* THÔNG TIN MÓN ĂN */
    .od-food {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
    }
    .od-food-image {
        position: relative;
        width: 62px;
        height: 62px;
        flex-shrink: 0;
        border: 1px solid #eef0f4;
        border-radius: 8px;
        background: #f8fafc;
        overflow: hidden;
    }
    .od-food-image img {
        position: relative;
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        background: #fff;
        z-index: 1;
    }
    .od-food-image img[hidden] {
        display: none !important;
    }
    .od-image-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #cbd5e1;
        font-size: 22px;
    }
    .od-food-info {
        flex: 1;
        min-width: 0;
    }
    .od-food-name {
        display: block;
        color: var(--od-text);
        font-size: 13px;
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    /* PHÂN LOẠI VÀ TOPPING */
    .od-variants {
        margin-top: 9px;
    }
    .od-variant-label {
        display: block;
        margin-bottom: 5px;
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
    }
    .od-variant-list {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
    }
    .od-variant-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        max-width: 100%;
        padding: 4px 7px;
        color: #c75b38;
        font-size: 11px;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    /* GHI CHÚ RIÊNG TỪNG MÓN */
    .od-item-note {
        margin-top: 9px;
        padding: 8px 10px;
        border-left: 3px solid #f59e0b;
        border-radius: 5px;
        background: #fffbeb;
        color: #92400e;
        font-size: 11px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }
    .od-item-note strong {
        font-weight: 700;
    }
    .od-item-note i {
        margin-right: 4px;
        color: #d97706;
    }
    .od-note-content {
        white-space: pre-wrap;
    }
    .od-no-requirement {
        display: block;
        margin-top: 6px;
        color: #94a3b8;
        font-size: 11px;
        font-style: italic;
    }

    /* SỐ LƯỢNG VÀ GIÁ TIỀN */
    .od-quantity {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        padding: 4px 7px;
        background: #f1f5f9;
        border-radius: 6px;
        color: #465367;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }
    .od-unit-price {
        color: #465367;
        font-size: 12px;
        white-space: nowrap;
    }
    .od-line-total {
        color: var(--od-primary);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* TỔNG TIỀN */
    .od-total-box {
        margin: 16px 20px 20px;
        padding: 16px;
        border: 1px solid var(--od-border);
        border-radius: 9px;
        background: #f8fafc;
    }
    .od-total-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
        color: #64748b;
        font-size: 13px;
    }
    .od-total-row strong {
        color: var(--od-text);
        font-weight: 600;
        white-space: nowrap;
    }
    .od-discount strong {
        color: #15803d;
    }
    .od-grand-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-top: 15px;
        margin-top: 15px;
        border-top: 1px dashed #cbd5e1;
    }
    .od-grand-total span {
        font-size: 13px;
        font-weight: 700;
    }
    .od-grand-total strong {
        color: var(--od-primary);
        font-size: 21px;
        font-weight: 800;
        white-space: nowrap;
    }

    /* THÔNG TIN ĐƠN HÀNG */
    .od-info-list {
        padding: 7px 20px 18px;
        margin: 0;
    }
    .od-info-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #eef0f4;
    }
    .od-info-row:last-child {
        border-bottom: none;
    }
    .od-info-row dt {
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
        flex-shrink: 0;
    }
    .od-info-row dd {
        margin: 0;
        color: var(--od-text);
        font-size: 12px;
        font-weight: 600;
        text-align: right;
        overflow-wrap: anywhere;
        min-width: 0;
    }
    .od-info-row-full {
        flex-direction: column;
        gap: 8px;
    }
    .od-info-row-full dd {
        width: 100%;
        text-align: left;
    }
    .od-payment-time {
        display: block;
        color: #64748b;
        font-weight: 400;
    }
    .od-highlight {
        color: var(--od-primary) !important;
    }
    .od-general-note {
        padding: 10px 12px;
        border: 1px solid #fde68a;
        border-radius: 7px;
        background: #fffbeb;
        color: #92400e;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.7;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }
    .od-address {
        padding: 11px 12px;
        border-radius: 7px;
        background: #f8fafc;
        color: #465367;
        font-weight: 500;
        line-height: 1.7;
    }

    /* CẬP NHẬT TRẠNG THÁI */
    .od-status-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        width: 100%;
        margin: 0;
    }
    .od-status-select {
        flex: 1;
        min-width: 120px;
        height: 38px;
        padding: 8px 10px;
        border: 1px solid #dce1e9;
        border-radius: 7px;
        background: #fff;
        color: var(--od-text);
        font-size: 12px;
        outline: none;
    }
    .od-status-select:focus {
        border-color: var(--od-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.1);
    }
    .od-save-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 8px 13px;
        border: none;
        border-radius: 7px;
        background: var(--od-primary);
        color: #fff;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .od-save-button:hover {
        background: #bd4933;
    }
    .od-status-locked {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #94a3b8;
        font-size: 12px;
        font-weight: 500;
    }

    /* KHÔNG CÓ MÓN ĂN */
    .od-empty {
        padding: 40px 15px !important;
        color: #94a3b8;
        text-align: center;
    }
    .od-empty i {
        display: block;
        margin-bottom: 12px;
        font-size: 28px;
        color: var(--od-primary);
    }

    /* RESPONSIVE */
    @media (max-width: 1200px) {
        .od-grid {
            grid-template-columns: minmax(0, 1.6fr) minmax(260px, 1fr);
            gap: 15px;
        }
        .od-aside {
            gap: 15px;
        }
        .od-food-image {
            width: 48px;
            height: 48px;
        }
        .od-food {
            gap: 8px;
        }
        .od-table th, .od-table td {
            padding: 13px 8px;
        }
    }
    @media (max-width: 1000px) {
        .od-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .od-aside {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 600px) {
        .od-header {
            padding: 16px;
        }
        .od-header h1 {
            font-size: 18px;
        }
        .od-aside {
            grid-template-columns: minmax(0, 1fr);
        }
        .od-panel-heading {
            padding: 15px;
        }
        .od-total-box {
            margin: 14px;
        }
        .od-grand-total strong {
            font-size: 18px;
        }
    }
</style>

<div class="admin-page od-page">
    <!-- THÔNG BÁO -->
    @if(session('success'))
        <div class="od-alert od-alert-success">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="od-alert od-alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="od-alert od-alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <!-- TIÊU ĐỀ -->
    <div class="od-header">
        <h1>
            CHI TIẾT ĐƠN HÀNG:
            <span class="od-order-code">#{{ $orderCode }}</span>
        </h1>
        <a href="{{ route('admin.orders.index') }}" class="od-back-button">
            <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
        </a>
    </div>

    <div class="od-grid">
        <!-- DANH SÁCH MÓN ĂN -->
        <section class="od-panel">
            <div class="od-panel-heading">
                <i class="fa-solid fa-utensils"></i>
                <h2>DANH SÁCH MÓN ĂN CẦN LÀM</h2>
            </div>
            <div class="od-table-scroll">
                <table class="od-table">
                    <thead>
                        <tr>
                            <th>Món ăn &amp; Yêu cầu</th>
                            <th class="od-center">SL</th>
                            <th class="od-right">Đơn giá</th>
                            <th class="od-right">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php
                                $lineTotal = (int) $item->quantity * (int) $item->price;
                                $imageUrl = $getImageUrl($item->image ?? null);

                                // Lấy phân loại và topping đã lưu trong chi tiết đơn hàng
                                $rawVariants = $item->variants_selected ?? [];

                                // Hỗ trợ dữ liệu JSON và dữ liệu mảng
                                if (is_string($rawVariants)) {
                                    $decodedVariants = json_decode($rawVariants, true);

                                    if (is_array($decodedVariants)) {
                                        $rawVariants = $decodedVariants;
                                    } elseif (is_string($decodedVariants)) {
                                        $rawVariants = [$decodedVariants];
                                    } elseif (trim($rawVariants) !== '') {
                                        $rawVariants = [$rawVariants];
                                    } else {
                                        $rawVariants = [];
                                    }
                                }

                                if (!is_array($rawVariants)) {
                                    $rawVariants = [];
                                }

                                $variants = [];
                                $itemNotes = [];

                                // Hỗ trợ trường note riêng nếu Controller có trả về
                                $directNote = trim((string) ($item->note ?? ''));

                                if ($directNote !== '') {
                                    $itemNotes[] = $directNote;
                                }

                                // Tách phân loại, topping và ghi chú
                                foreach ($rawVariants as $variant) {
                                    if (is_array($variant)) {
                                        $variantName = $variant['name']
                                            ?? $variant['label']
                                            ?? '';

                                        $variantValue = $variant['value'] ?? '';

                                        if (is_scalar($variantName) && is_scalar($variantValue)) {
                                            $variant = trim((string) $variantName);

                                            if ((string) $variantValue !== '') {
                                                $variant .= ($variant !== '' ? ': ' : '').$variantValue;
                                            }
                                        } else {
                                            continue;
                                        }
                                    }

                                    if (!is_scalar($variant)) continue;

                                    $variant = trim((string) $variant);

                                    if ($variant === '') continue;

                                    // Ghi chú được CartController lưu dưới dạng "Ghi chú: ..."
                                    if (preg_match('/^(ghi\s*chú|note)\s*:\s*(.*)$/isu', $variant, $matches)) {
                                        $noteContent = trim($matches[2]);

                                        if ($noteContent !== '') {
                                            $itemNotes[] = $noteContent;
                                        }
                                    } else {
                                        $variants[] = $variant;
                                    }
                                }

                                $variants = array_values($variants);
                                $itemNotes = array_values(array_unique($itemNotes));
                            @endphp

                            <tr>
                                <td>
                                    <div class="od-food">
                                        <!-- ẢNH MÓN ĂN -->
                                        <div class="od-food-image">
                                            <span class="od-image-placeholder">
                                                <i class="fa-solid fa-utensils"></i>
                                            </span>
                                            @if($imageUrl)
                                                <img src="{{ $imageUrl }}"
                                                     alt="{{ $item->name }}"
                                                     loading="lazy"
                                                     onerror="this.hidden=true;">
                                            @endif
                                        </div>

                                        <!-- TÊN VÀ YÊU CẦU MÓN ĂN -->
                                        <div class="od-food-info">
                                            <strong class="od-food-name">
                                                {{ $item->name }}
                                            </strong>

                                            <!-- PHÂN LOẠI / TOPPING -->
                                            @if(count($variants) > 0)
                                                <div class="od-variants">
                                                    <span class="od-variant-label">
                                                        Phân loại / Topping:
                                                    </span>
                                                    <div class="od-variant-list">
                                                        @foreach($variants as $variant)
                                                            <span class="od-variant-item">
                                                                {{ $variant }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            <!-- GHI CHÚ RIÊNG CỦA MÓN -->
                                            @if(count($itemNotes) > 0)
                                                <div class="od-item-note">
                                                    <strong>
                                                        <i class="fa-regular fa-note-sticky"></i>
                                                        Ghi chú:
                                                    </strong>
                                                    <div class="od-note-content">{{ implode("\n", $itemNotes) }}</div>
                                                </div>
                                            @endif

                                            @if(empty($variants) && empty($itemNotes))
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- SỐ LƯỢNG -->
                                <td class="od-center">
                                    <span class="od-quantity">
                                        ×{{ $item->quantity }}
                                    </span>
                                </td>

                                <!-- ĐƠN GIÁ -->
                                <td class="od-right">
                                    <span class="od-unit-price">
                                        {{ number_format((int) $item->price, 0, ',', '.') }}đ
                                    </span>
                                </td>

                                <!-- THÀNH TIỀN -->
                                <td class="od-right">
                                    <strong class="od-line-total">
                                        {{ number_format($lineTotal, 0, ',', '.') }}đ
                                    </strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="od-empty">
                                    <i class="fa-solid fa-utensils"></i>
                                    Đơn hàng chưa có món ăn.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- TỔNG THANH TOÁN -->
            <div class="od-total-box">
                <div class="od-total-row">
                    <span>Tổng tiền hàng:</span>
                    <strong>{{ number_format((int) $itemTotal, 0, ',', '.') }}đ</strong>
                </div>
                <div class="od-total-row">
                    <span>Phí vận chuyển:</span>
                    <strong>{{ number_format((int) $order->shipping_fee, 0, ',', '.') }}đ</strong>
                </div>
                <div class="od-total-row od-discount">
                    <span>Giảm giá:</span>
                    <strong>-{{ number_format((int) $order->discount_amount, 0, ',', '.') }}đ</strong>
                </div>
                <div class="od-grand-total">
                    <span>TỔNG THANH TOÁN</span>
                    <strong>{{ number_format((int) $order->total_price, 0, ',', '.') }}đ</strong>
                </div>
            </div>
        </section>

        <!-- THÔNG TIN BÊN PHẢI -->
        <aside class="od-aside">
            <!-- TRẠNG THÁI ĐƠN HÀNG -->
            <section class="od-panel">
                <div class="od-panel-heading">
                    <i class="fa-solid fa-receipt"></i>
                    <h2>THÔNG TIN ĐƠN HÀNG</h2>
                </div>
                <dl class="od-info-list">
                    <div class="od-info-row">
                        <dt>Trạng thái:</dt>
                        <dd>
                            <span class="status-pill {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </dd>
                    </div>
                    <div class="od-info-row">
                        <dt>Ngày đặt:</dt>
                        <dd>
                            {{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') : '—' }}
                        </dd>
                    </div>
                    <div class="od-info-row">
                        <dt>Thanh toán:</dt>
                        <dd>
                            @if((int) $order->method === 2)
                                Chuyển khoản
                            @else
                                Tiền mặt
                            @endif
                        </dd>
                    </div>
                    @if ($order->isBankTransfer())
                        <div class="od-info-row od-info-row-full">
                            <dt>Trạng thái thanh toán:</dt>
                            <dd>
                                <strong class="payment-status-text">{{ $order->paymentStatusLabel() }}</strong>
                                @if ($order->isPaid() && $order->created_at)
                                    <time class="od-payment-time" datetime="{{ $order->created_at->toAtomString() }}">
                                        {{ $order->created_at->format('d/m/Y H:i') }}
                                    </time>
                                @elseif ($order->canConfirmPayment())
                                    <form action="{{ route('admin.orders.confirm-payment', $order) }}"
                                          method="POST" class="od-status-form">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="od-save-button">
                                            <i class="fa-solid fa-check"></i>
                                            Xác nhận đã nhận thanh toán
                                        </button>
                                    </form>
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div class="od-info-row">
                        <dt>Cập nhật lần cuối:</dt>
                        <dd>
                            {{ $order->updated_at ? \Carbon\Carbon::parse($order->updated_at)->format('d/m/Y H:i') : '—' }}
                        </dd>
                    </div>

                    <!-- GHI CHÚ CHUNG CỦA ĐƠN HÀNG -->
                    <div class="od-info-row od-info-row-full">
                        <dt>Ghi chú chung:</dt>
                        <dd>
                            <div class="od-general-note">{{ $order->note ?: 'Không có ghi chú chung' }}</div>
                        </dd>
                    </div>

                    <!-- CẬP NHẬT TRẠNG THÁI -->
                    <div class="od-info-row od-info-row-full">
                        <dt>Cập nhật trạng thái:</dt>
                        <dd>
                            @if($isFinalStatus)
                                <span class="od-status-locked">
                                    <i class="fa-solid fa-lock"></i>
                                    Không thể đổi trạng thái
                                </span>
                            @else
                                <form action="{{ route('admin.orders.update-status', $order->id_order) }}"
                                      method="POST"
                                      class="od-status-form"
                                      id="orderStatusForm"
                                      data-current-status="{{ $order->status }}">
                                    @csrf
                                    <select name="status"
                                            class="od-status-select"
                                            id="orderStatusSelect"
                                            aria-label="Cập nhật trạng thái đơn {{ $orderCode }}">
                                        @foreach($orderStatuses as $statusValue => $statusName)
                                            <option value="{{ $statusValue }}"
                                                    @selected((int) $order->status === (int) $statusValue)>
                                                {{ $statusName }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="od-save-button">
                                        Lưu
                                    </button>
                                </form>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- THÔNG TIN KHÁCH HÀNG -->
            <section class="od-panel">
                <div class="od-panel-heading">
                    <i class="fa-solid fa-user"></i>
                    <h2>THÔNG TIN KHÁCH HÀNG</h2>
                </div>
                <dl class="od-info-list">
                    <div class="od-info-row">
                        <dt>Họ và tên:</dt>
                        <dd>
                            {{ mb_strtoupper($order->customer_name ?? '', 'UTF-8') }}
                        </dd>
                    </div>
                    <div class="od-info-row">
                        <dt>Điện thoại:</dt>
                        <dd class="od-highlight">
                            {{ $order->customer_phone ?: '—' }}
                        </dd>
                    </div>
                    <div class="od-info-row od-info-row-full">
                        <dt>
                            <i class="fa-solid fa-location-dot"></i>
                            Địa chỉ nhận hàng:
                        </dt>
                        <dd>
                            <div class="od-address">
                                {{ $order->customer_address ?: 'Chưa cập nhật địa chỉ' }}
                            </div>
                        </dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('orderStatusForm');
        const select = document.getElementById('orderStatusSelect');

        if (!form || !select) return;

        form.addEventListener('submit', function (event) {
            const currentStatus = form.dataset.currentStatus;
            const newStatus = select.value;

            if (currentStatus === newStatus) {
                event.preventDefault();

                if (typeof showSiteToast === 'function') {
                    showSiteToast('Trạng thái đơn hàng chưa thay đổi.', 'info');
                } else {
                    alert('Trạng thái đơn hàng chưa thay đổi.');
                }
                return;
            }

            const statusName = select.options[select.selectedIndex].textContent.trim();
            const confirmed = window.confirm(
                'Bạn có chắc chắn muốn chuyển trạng thái đơn hàng thành "' +
                statusName + '" không?'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            const button = form.querySelector('button[type="submit"]');

            if (button) {
                button.disabled = true;
                button.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Đang lưu...';
            }
        });
    });
</script>
@endsection
