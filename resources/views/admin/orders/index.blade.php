@extends('layouts.app')

@section('content')
@php
    $title = 'Quản lý đơn hàng';

    $statusTabs = [
        ['value' => null, 'label' => 'Tất cả', 'icon' => ''],
        ['value' => 0, 'label' => 'Chờ xác nhận', 'icon' => ''],
        ['value' => 4, 'label' => 'Đang chuẩn bị', 'icon' => ''],
        ['value' => 5, 'label' => 'Đang giao', 'icon' => ''],
        ['value' => 1, 'label' => 'Đã giao', 'icon' => ''],
        ['value' => 2, 'label' => 'Đã hủy', 'icon' => ''],
    ];
@endphp

<style>
    /* ==================== CẤU HÌNH CHUNG ==================== */

    .od-page {
        --od-primary: #d65c43;
        --od-primary-light: #fff1e9;
        --od-text: #293548;
        --od-muted: #8490a3;
        --od-border: #e7eaf0;
        --od-background: #f8f9fc;

        width: 100%;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
        color: var(--od-text);
    }

    .od-page *,
    .od-page *::before,
    .od-page *::after {
        box-sizing: border-box;
    }

    .od-page button,
    .od-page select,
    .od-page input {
        font-family: inherit;
    }

    /* ==================== TIÊU ĐỀ ==================== */

    .od-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        padding: 22px 24px;
        margin-bottom: 20px;
        background: #ffffff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
    }

    .od-header-left {
        flex: 1;
        min-width: 0;
    }

    .od-header h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.4;
        color: var(--od-text);
    }

    .od-header-description {
        margin: 5px 0 0;
        color: var(--od-muted);
        font-size: 13px;
        font-weight: 400;
    }

    /* ==================== BỘ LỌC SẮP XẾP ==================== */

    .od-sort-form {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }

    .od-sort-select {
        height: 42px;
        min-width: 165px;
        padding: 9px 13px;
        background: #fff;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        color: var(--od-text);
        font-size: 13px;
        font-weight: 500;
        outline: none;
        cursor: pointer;
        transition: .2s;
    }

    .od-sort-select:focus {
        border-color: var(--od-primary);
        box-shadow: 0 0 0 3px rgba(214, 92, 67, .10);
    }

    .od-filter-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 42px;
        padding: 10px 18px;
        border: none;
        border-radius: 8px;
        background: linear-gradient(100deg, #d65c43, #ed954c);
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: .2s;
    }

    .od-filter-button:hover {
        filter: brightness(.96);
    }

    /* ==================== THÔNG BÁO ==================== */

    .od-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        border-radius: 9px;
        margin-bottom: 18px;
        font-size: 13px;
        font-weight: 500;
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

    /* ==================== PANEL DANH SÁCH ==================== */

    .od-panel {
        background: #ffffff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
        overflow: hidden;
    }

    .od-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 20px 24px;
        border-bottom: 1px solid var(--od-border);
    }

    .od-panel-heading h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: var(--od-text);
    }

    .od-total-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: var(--od-primary-light);
        color: var(--od-primary);
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* ==================== TAB TRẠNG THÁI ==================== */

    .od-status-tabs {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 17px 24px;
        border-bottom: 1px solid var(--od-border);
        overflow-x: auto;
        scrollbar-width: thin;
    }

    .od-status-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        flex-shrink: 0;
        padding: 10px 14px;
        border: 1px solid transparent;
        border-radius: 8px;
        background: transparent;
        color: #64748b;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        white-space: nowrap;
        transition: .2s;
    }

    .od-status-tab:hover {
        background: #f8fafc;
        color: var(--od-primary);
        text-decoration: none;
    }

    .od-status-tab.is-active {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--od-primary);
        font-weight: 650;
    }

    .od-status-tab i {
        font-size: 12px;
    }

    /* ==================== BẢNG ĐƠN HÀNG ==================== */

    .od-table-scroll {
        width: 100%;
        overflow-x: auto;
    }

    .od-table {
        width: 100%;
        min-width: 1080px;
        border-collapse: collapse;
        border-spacing: 0;
        font-size: 13px;
    }

    .od-table thead {
        background: #f8fafc;
    }

    .od-table th {
        padding: 15px 17px;
        border-bottom: 1px solid var(--od-border);
        color: #64748b;
        font-size: 12px;
        font-weight: 650;
        text-align: left;
        white-space: nowrap;
    }

    .od-table td {
        padding: 17px;
        border-bottom: 1px solid #eef0f4;
        vertical-align: middle;
        color: var(--od-text);
    }

    .od-table tbody tr {
        transition: background .15s;
    }

    .od-table tbody tr:hover {
        background: #fffaf7;
    }

    .od-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* ==================== MÃ ĐƠN HÀNG ==================== */

    .od-order-code {
        color: var(--od-primary);
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .od-order-code:hover {
        color: #b94732;
        text-decoration: underline;
    }

    .od-order-reference {
        display: block;
        font-size: 11px;
        color: var(--od-muted);
        margin-top: 3px;
    }

    /* ==================== NGÀY GIỜ ==================== */

    .od-date {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: #465367;
        white-space: nowrap;
    }

    .od-time {
        display: block;
        font-size: 12px;
        color: var(--od-muted);
        margin-top: 3px;
        white-space: nowrap;
    }

    .od-time i {
        font-size: 10px;
        margin-right: 3px;
    }

    /* ==================== KHÁCH HÀNG ==================== */

    .od-customer {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 155px;
    }

    .od-customer-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        flex-shrink: 0;
        border-radius: 50%;
        background: #fff0e6;
        color: var(--od-primary);
        font-size: 15px;
    }

    .od-customer-name {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.5;
        color: var(--od-text);
        overflow-wrap: anywhere;
    }

    /* ==================== THANH TOÁN ==================== */

    .od-payment {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 9px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .od-payment-cash {
        background: #ecfdf3;
        color: #15803d;
    }

    .od-payment-bank {
        background: #edf4ff;
        color: #3567b7;
    }

    .od-payment i {
        font-size: 12px;
    }

    /* ==================== TỔNG TIỀN ==================== */

    .od-total-price {
        display: block;
        font-size: 14px;
        font-weight: 700;
        color: #293548;
        white-space: nowrap;
    }

    .od-price-heading,
    .od-price-cell {
        text-align: right !important;
    }

    /* ==================== TRẠNG THÁI ĐƠN HÀNG ==================== */

    .od-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 650;
        white-space: nowrap;
    }

    .od-status-pill::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }

    /* Chờ xác nhận */

    .od-status-pending {
        background: #fff5dc;
        color: #b45309;
    }

    /* Đang chuẩn bị */

    .od-status-preparing {
        background: #f3e8ff;
        color: #7c3aed;
    }

    /* Đang giao */

    .od-status-shipping {
        background: #eaf2ff;
        color: #2563eb;
    }

    /* Đã giao */

    .od-status-delivered {
        background: #e9f9ef;
        color: #15803d;
    }

    /* Đã hủy */

    .od-status-cancelled {
        background: #feecec;
        color: #dc2626;
    }

    /* Trạng thái khác */

    .od-status-unknown {
        background: #f1f3f6;
        color: #64748b;
    }

    /* ==================== THAO TÁC ==================== */

    .od-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        min-width: 235px;
    }

    .od-update-form {
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 0;
    }

    .od-status-select {
        width: 125px;
        height: 35px;
        padding: 6px 8px;
        border: 1px solid #dce1e9;
        border-radius: 7px;
        background: #ffffff;
        color: #465367;
        font-size: 11px;
        font-weight: 500;
        outline: none;
        cursor: pointer;
        transition: .2s;
    }

    .od-status-select:focus {
        border-color: var(--od-primary);
        box-shadow: 0 0 0 3px rgba(214, 92, 67, .08);
    }

    .od-save-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 35px;
        padding: 7px 10px;
        border: none;
        border-radius: 7px;
        background: #d65c43;
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
        transition: .2s;
    }

    .od-save-button:hover:not(:disabled) {
        background: #bc4934;
    }

    .od-save-button:disabled {
        background: #d9dde5;
        color: #ffffff;
        cursor: not-allowed;
    }

    .od-detail-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        flex-shrink: 0;
        border: 1px solid #dce1e9;
        border-radius: 7px;
        background: #ffffff;
        color: #64748b;
        text-decoration: none;
        font-size: 14px;
        transition: .2s;
    }

    .od-detail-button:hover {
        background: #fff1e9;
        border-color: #f3c5b4;
        color: var(--od-primary);
        text-decoration: none;
    }

    .od-status-locked {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #94a3b8;
        font-size: 11px;
        white-space: nowrap;
        padding-right: 5px;
    }

    .od-status-locked i {
        font-size: 11px;
    }

    /* ==================== KHÔNG CÓ ĐƠN HÀNG ==================== */

    .od-empty-state {
        padding: 65px 20px !important;
        text-align: center;
    }

    .od-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        height: 70px;
        margin: 0 auto 16px;
        border-radius: 50%;
        background: #fff1e9;
        color: var(--od-primary);
        font-size: 28px;
    }

    .od-empty-title {
        margin: 0 0 5px;
        color: var(--od-text);
        font-size: 16px;
        font-weight: 600;
    }

    .od-empty-description {
        margin: 0;
        color: var(--od-muted);
        font-size: 13px;
    }

    /* ==================== PHÂN TRANG ==================== */

    .od-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 19px 24px;
        border-top: 1px solid var(--od-border);
        background: #ffffff;
    }

    .od-pagination-info {
        color: var(--od-muted);
        font-size: 12px;
    }

    .od-pagination-info strong {
        color: var(--od-text);
        font-weight: 600;
    }

    .od-pagination nav {
        margin: 0;
    }

    .od-pagination .pagination {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 0;
        margin: 0;
        list-style: none;
    }

    .od-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 33px;
        height: 33px;
        padding: 5px 10px;
        background: #ffffff;
        border: 1px solid var(--od-border);
        border-radius: 7px;
        color: #64748b;
        font-size: 12px;
        text-decoration: none;
        transition: .2s;
    }

    .od-pagination .page-link:hover {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--od-primary);
    }

    .od-pagination .page-item.active .page-link {
        background: var(--od-primary);
        border-color: var(--od-primary);
        color: #ffffff;
    }

    .od-pagination .page-item.disabled .page-link {
        background: #f8fafc;
        color: #cbd5e1;
        pointer-events: none;
    }

    /* ==================== RESPONSIVE ==================== */

    @media (max-width: 1100px) {
        .od-table th,
        .od-table td {
            padding: 14px 12px;
        }
    }

    @media (max-width: 768px) {
        .od-header {
            padding: 18px;
            gap: 15px;
        }

        .od-header h1 {
            font-size: 19px;
        }

        .od-header-description {
            font-size: 12px;
        }

        .od-panel-heading {
            padding: 17px;
        }

        .od-status-tabs {
            padding: 13px 15px;
            gap: 5px;
        }

        .od-status-tab {
            font-size: 12px;
            padding: 9px 12px;
        }

        .od-pagination {
            padding: 16px;
        }
    }

    @media (max-width: 480px) {
        .od-header-left {
            flex-basis: 100%;
        }

        .od-sort-form {
            width: 100%;
        }

        .od-sort-select {
            min-width: 0;
            flex: 1;
        }

        .od-header h1 {
            font-size: 18px;
        }

        .od-panel-heading h2 {
            font-size: 15px;
        }

        .od-pagination {
            justify-content: center;
        }

        .od-pagination-info {
            width: 100%;
            text-align: center;
        }
    }
</style>

<div class="admin-page od-page">

    <!-- ==================== TIÊU ĐỀ ==================== -->

    <div class="od-header">

        <div class="od-header-left">
            <h1>DANH SÁCH ĐƠN HÀNG</h1>
        </div>

        <!-- BỘ LỌC SẮP XẾP -->

        <form
            class="od-sort-form"
            method="GET"
            action="{{ route('admin.orders.index') }}"
        >
            @if($activeStatus !== null)
                <input
                    type="hidden"
                    name="status"
                    value="{{ $activeStatus }}"
                >
            @endif

            <select
                class="od-sort-select"
                name="sort"
                aria-label="Sắp xếp đơn hàng"
            >
                <option
                    value="newest"
                    @selected($sort === 'newest')
                >
                    Đơn mới nhất
                </option>

                <option
                    value="highest"
                    @selected($sort === 'highest')
                >
                    Giá trị cao nhất
                </option>
            </select>

            <button
                type="submit"
                class="od-filter-button"
            >
                <i class="fa-solid fa-filter"></i>
                Lọc
            </button>
        </form>

    </div>

    <!-- ==================== THÔNG BÁO ==================== -->

    @if(session('success'))
        <div class="od-alert od-alert-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="od-alert od-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="od-alert od-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <!-- ==================== DANH SÁCH ĐƠN HÀNG ==================== -->

    <section class="od-panel">

        <div class="od-panel-heading">

            <h2>
                Thông tin đơn hàng
            </h2>

            <span class="od-total-count">
                <i class="fa-solid fa-receipt"></i>
                {{ $orders->total() }} đơn hàng
            </span>

        </div>

        <!-- ==================== TAB TRẠNG THÁI ==================== -->

        <div
            class="od-status-tabs"
            aria-label="Lọc trạng thái đơn hàng"
        >

            @foreach($statusTabs as $statusTab)

                @php
                    $isStatusActive = $statusTab['value'] === null
                        ? $activeStatus === null
                        : (string) $activeStatus ===
                          (string) $statusTab['value'];

                    $tabQuery = [
                        'sort' => $sort
                    ];

                    if ($statusTab['value'] !== null) {
                        $tabQuery['status'] = $statusTab['value'];
                    }
                @endphp

                <a
                    href="{{ route('admin.orders.index', $tabQuery) }}"
                    class="od-status-tab {{ $isStatusActive ? 'is-active' : '' }}"
                    @if($isStatusActive)
                        aria-current="page"
                    @endif
                >
                    <i class="fa-solid {{ $statusTab['icon'] }}"></i>

                    {{ $statusTab['label'] }}
                </a>

            @endforeach

        </div>

        <!-- ==================== BẢNG ĐƠN HÀNG ==================== -->

        <div class="od-table-scroll">

            <table class="od-table">

                <thead>
                    <tr>
                        <th>Mã đơn hàng</th>
                        <th>Ngày đặt</th>
                        <th>Khách hàng</th>
                        <th>Thanh toán</th>
                        <th>Cập nhật</th>

                        <th class="od-price-heading">
                            Tổng tiền
                        </th>

                        <th>Trạng thái</th>

                        <th style="text-align: right;">
                            Thao tác
                        </th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($orders as $order)

                        @php
                            $status = (int) $order->status;

                            $statusLabel =
                                $orderStatusLabels[$status]
                                ?? 'Không xác định';

                            $statusClass = match($status) {
                                0 => 'od-status-pending',
                                4 => 'od-status-preparing',
                                5 => 'od-status-shipping',
                                1 => 'od-status-delivered',
                                2 => 'od-status-cancelled',
                                default => 'od-status-unknown',
                            };

                            $orderCode = 'DH' . str_pad(
                                (string) $order->id_order,
                                3,
                                '0',
                                STR_PAD_LEFT
                            );

                            $isFinalStatus = in_array(
                                $status,
                                $finalOrderStatuses,
                                true
                            );

                            $createdDate = $order->created_at
                                ? \Carbon\Carbon::parse($order->created_at)
                                : null;

                            $updatedDate = $order->updated_at
                                ? \Carbon\Carbon::parse($order->updated_at)
                                : null;
                        @endphp

                        <tr>

                            <!-- MÃ ĐƠN HÀNG -->

                            <td>

                                <a
                                    class="od-order-code"
                                    href="{{ route('admin.orders.show', $order->id_order) }}"
                                    title="Xem chi tiết {{ $orderCode }}"
                                >
                                    {{ $orderCode }}
                                </a>
                            </td>

                            <!-- NGÀY ĐẶT -->

                            <td>

                                <span class="od-date">
                                    {{ $createdDate?->format('d/m/Y') ?? '—' }}
                                </span>

                                @if($createdDate)
                                    <span class="od-time">
                                        <i class="fa-regular fa-clock"></i>

                                        {{ $createdDate->format('H:i') }}
                                    </span>
                                @endif

                            </td>

                            <!-- KHÁCH HÀNG -->

                            <td>

                                <div class="od-customer">
                                    <span class="od-customer-name">
                                        {{ $order->customer_name ?? 'Khách hàng' }}
                                    </span>

                                </div>

                            </td>

                            <!-- PHƯƠNG THỨC THANH TOÁN -->

                            <td>

                                @if((int) $order->method === 2)

                                    <span class="od-payment od-payment-bank">
                                        Chuyển khoản

                                    </span>
                                    <div><small class="payment-status-text">{{ $order->paymentStatusLabel }}</small></div>

                                @else

                                    <span class="od-payment od-payment-cash">

                                        Tiền mặt

                                    </span>

                                @endif

                            </td>

                            <!-- NGÀY CẬP NHẬT -->

                            <td>

                                <span class="od-date">
                                    {{ $updatedDate?->format('d/m/Y') ?? '—' }}
                                </span>

                                @if($updatedDate)

                                    <span class="od-time">
                                        <i class="fa-regular fa-clock"></i>

                                        {{ $updatedDate->format('H:i') }}
                                    </span>

                                @endif

                            </td>

                            <!-- TỔNG TIỀN -->

                            <td class="od-price-cell">

                                <span class="od-total-price">

                                    {{ number_format(
                                        (int) $order->total_price,
                                        0,
                                        ',',
                                        '.'
                                    ) }}đ

                                </span>

                            </td>

                            <!-- TRẠNG THÁI -->

                            <td>

                                <span class="od-status-pill {{ $statusClass }}">

                                    {{ $statusLabel }}

                                </span>

                            </td>

                            <!-- THAO TÁC -->

                            <td>

                                <div class="od-actions">

                                    @if($isFinalStatus)

                                        <span
                                            class="od-status-locked"
                                            title="Đơn hàng đã hoàn tất hoặc đã hủy"
                                        >
                                            <i class="fa-solid fa-lock"></i>

                                            Đã khóa trạng thái
                                        </span>

                                    @else

                                        <form
                                            action="{{ route('admin.orders.update-status', $order->id_order) }}"
                                            method="POST"
                                            class="od-update-form"
                                        >
                                            @csrf

                                            <select
                                                name="status"
                                                class="od-status-select"
                                                data-original-status="{{ $status }}"
                                                aria-label="Trạng thái đơn {{ $orderCode }}"
                                            >

                                                @foreach($orderStatuses as $statusValue => $statusName)

                                                    <option
                                                        value="{{ $statusValue }}"
                                                        @selected(
                                                            $status === (int) $statusValue
                                                        )
                                                    >
                                                        {{ $statusName }}
                                                    </option>

                                                @endforeach

                                            </select>

                                            <button
                                                type="submit"
                                                class="od-save-button"
                                                title="Lưu trạng thái đơn hàng"
                                            >

                                                <i class="fa-solid fa-check"></i>

                                                Lưu

                                            </button>

                                        </form>

                                    @endif

                                    <!-- XEM CHI TIẾT -->

                                    <a
                                        class="od-detail-button"
                                        href="{{ route('admin.orders.show', $order->id_order) }}"
                                        title="Xem chi tiết đơn hàng"
                                        aria-label="Xem chi tiết {{ $orderCode }}"
                                    >

                                        <i class="fa-regular fa-eye"></i>

                                    </a>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <!-- KHÔNG CÓ ĐƠN HÀNG -->

                        <tr>

                            <td
                                colspan="8"
                                class="od-empty-state"
                            >

                                <div class="od-empty-icon">
                                    <i class="fa-solid fa-receipt"></i>
                                </div>

                                <h3 class="od-empty-title">
                                    Không có đơn hàng
                                </h3>

                                <p class="od-empty-description">
                                    Hiện chưa có đơn hàng phù hợp với bộ lọc.
                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <!-- ==================== PHÂN TRANG ==================== -->

        <div class="od-pagination">

            <div class="od-pagination-info">

                @if($orders->total() > 0)

                    Hiển thị

                    <strong>
                        {{ $orders->firstItem() }}
                        -
                        {{ $orders->lastItem() }}
                    </strong>

                    trong tổng số

                    <strong>
                        {{ $orders->total() }}
                    </strong>

                    đơn hàng

                @else

                    Không có đơn hàng nào

                @endif

            </div>

            <div class="admin-pagination">

                {{ $orders->withQueryString()->links('admin.pagination') }}

            </div>

        </div>

    </section>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ==================== CẬP NHẬT TRẠNG THÁI ====================

        const updateForms = document.querySelectorAll(
            '.od-update-form'
        );

        updateForms.forEach(function (form) {

            const select = form.querySelector(
                '.od-status-select'
            );

            const saveButton = form.querySelector(
                '.od-save-button'
            );

            const originalStatus =
                select.dataset.originalStatus;

            let submitting = false;

            // Chỉ bật nút lưu khi trạng thái thay đổi
            function updateSaveButton() {

                saveButton.disabled =
                    submitting ||
                    select.value === originalStatus;

            }

            select.addEventListener('change', function () {

                updateSaveButton();

            });

            // Kiểm tra trước khi cập nhật
            form.addEventListener('submit', function (event) {

                if (
                    submitting ||
                    select.value === originalStatus
                ) {
                    event.preventDefault();
                    return;
                }

                const newStatus = select.value;

                // Xác nhận trước khi hủy đơn hàng
                if (newStatus === '2') {

                    const confirmed = window.confirm(
                        'Bạn có chắc chắn muốn hủy đơn hàng này không?'
                    );

                    if (!confirmed) {
                        event.preventDefault();
                        return;
                    }
                }

                // Xác nhận trước khi hoàn tất đơn hàng
                if (newStatus === '1') {

                    const confirmed = window.confirm(
                        'Xác nhận đơn hàng đã giao thành công?'
                    );

                    if (!confirmed) {
                        event.preventDefault();
                        return;
                    }
                }

                submitting = true;

                saveButton.disabled = true;

                saveButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Lưu...';

            });

            updateSaveButton();

        });

    });

    // Khôi phục nút khi người dùng quay lại bằng nút Back
    window.addEventListener('pageshow', function (event) {

        if (event.persisted) {

            document.querySelectorAll('.od-update-form')
                .forEach(function (form) {

                    const select = form.querySelector(
                        '.od-status-select'
                    );

                    const button = form.querySelector(
                        '.od-save-button'
                    );

                    button.disabled =
                        select.value ===
                        select.dataset.originalStatus;

                    button.innerHTML =
                        '<i class="fa-solid fa-check"></i> Lưu';

                });

        }

    });
</script>

@endsection
