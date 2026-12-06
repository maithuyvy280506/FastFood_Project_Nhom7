@extends('layouts.app')

@section('content')
@php
    $title = 'Tổng quan quản lý';
@endphp

<style>
    /* ==================== CẤU HÌNH CHUNG ==================== */

    .db-page {
        --db-primary: #d65c43;
        --db-text: #293548;
        --db-muted: #8490a3;
        --db-border: #e7eaf0;
        --db-background: #f8fafc;

        width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
        color: var(--db-text);
    }

    .db-page *,
    .db-page *::before,
    .db-page *::after {
        box-sizing: border-box;
    }

    .db-page input,
    .db-page button,
    .db-page select {
        font-family: inherit;
    }

    .db-page h1,
    .db-page h2,
    .db-page h3,
    .db-page p {
        margin: 0;
    }

    /* ==================== TIÊU ĐỀ DASHBOARD ==================== */

    .db-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 20px;
        padding: 22px 24px;
        margin-bottom: 22px;
        background: #ffffff;
        border: 1px solid var(--db-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
    }

    .db-header h1 {
        font-size: 22px;
        font-weight: 700;
        color: var(--db-text);
        line-height: 1.4;
    }

    .db-header-description {
        font-size: 13px;
        color: var(--db-muted);
        margin-top: 5px !important;
    }

    /* ==================== BỘ LỌC NGÀY ==================== */

    .db-date-filter {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 0;
    }

    .db-date-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .db-date-group label {
        color: #64748b;
        font-size: 13px;
        font-weight: 500;
        white-space: nowrap;
    }

    .db-date-input {
        height: 42px;
        min-width: 145px;
        padding: 9px 12px;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        background: #ffffff;
        color: var(--db-text);
        font-size: 13px;
        outline: none;
        cursor: pointer;
        transition: .2s;
    }

    .db-date-input:focus {
        border-color: var(--db-primary);
        box-shadow: 0 0 0 3px rgba(214, 92, 67, .10);
    }

    .db-filter-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 42px;
        padding: 10px 19px;
        border: none;
        border-radius: 8px;
        background: linear-gradient(100deg, #d65c43, #ed954c);
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
        white-space: nowrap;
    }

    .db-filter-button:hover {
        filter: brightness(.96);
    }

    .db-filter-button:disabled {
        opacity: .65;
        cursor: not-allowed;
    }

    .db-refresh-button {
        border: 1px solid var(--db-border);
        background: #ffffff;
        color: var(--db-text);
    }

    /* ==================== THẺ THỐNG KÊ ==================== */

    .db-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 24px;
    }

    .db-stat-card {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        min-width: 0;
        min-height: 115px;
        padding: 22px 18px;
        background: #ffffff;
        border: 1px solid var(--db-border);
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(30, 41, 59, .035);
        transition: transform .2s, box-shadow .2s;
    }

    .db-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 7px 20px rgba(30, 41, 59, .07);
    }

    .db-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 12px;
        font-size: 20px;
        flex-shrink: 0;
    }

    .db-icon-green {
        background: #e9f9ef;
        color: #15803d;
    }

    .db-icon-orange {
        background: #fff1e6;
        color: #e76f38;
    }

    .db-icon-blue {
        background: #edf4ff;
        color: #2563eb;
    }

    .db-icon-red {
        background: #feecec;
        color: #dc2626;
    }

    .db-stat-content {
        flex: 1;
        min-width: 0;
    }

    .db-stat-label {
        font-size: 13px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 7px !important;
    }

    .db-stat-value {
        display: block;
        color: var(--db-text);
        font-size: clamp(20px, 1.7vw, 27px);
        font-weight: 700;
        line-height: 1.3;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    .db-stat-description {
        display: block;
        margin-top: 5px;
        color: #94a3b8;
        font-size: 11px;
    }

    /* ==================== PANEL CHUNG ==================== */

    .db-panel {
        min-width: 0;
        background: #ffffff;
        border: 1px solid var(--db-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
        overflow: hidden;
    }

    .db-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        min-height: 75px;
        padding: 20px 22px;
        border-bottom: 1px solid var(--db-border);
    }

    .db-panel-title {
        display: flex;
        align-items: center;
        gap: 9px;
        color: var(--db-text);
        font-size: 16px;
        font-weight: 700;
        line-height: 1.4;
    }

    .db-panel-title i {
        color: var(--db-primary);
        font-size: 15px;
    }

    .db-panel-description {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        color: var(--db-muted);
    }

    .db-view-all {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: var(--db-primary);
        text-decoration: none;
        white-space: nowrap;
    }

    .db-view-all:hover {
        color: #b94732;
        text-decoration: underline;
    }

    /* ==================== BIỂU ĐỒ VÀ ĐƠN CHỜ ==================== */

    .db-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(0, 1fr);
        gap: 22px;
        margin-bottom: 24px;
        align-items: stretch;
    }

    /* ==================== BIỂU ĐỒ ==================== */

    .db-chart-range {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 11px;
        background: #f8fafc;
        border: 1px solid var(--db-border);
        border-radius: 7px;
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        white-space: nowrap;
    }

    .db-chart-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 20px 24px 0;
    }

    .db-chart-total {
        font-size: 29px;
        font-weight: 700;
        color: var(--db-text);
        line-height: 1.3;
    }

    .db-chart-caption {
        display: block;
        color: var(--db-muted);
        font-size: 12px;
        margin-top: 3px;
    }

    .db-chart-legend {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #64748b;
        font-size: 12px;
    }

    .db-legend-dot {
        width: 10px;
        height: 10px;
        background: var(--db-primary);
        border-radius: 50%;
        flex-shrink: 0;
    }

    .db-chart-wrapper {
        position: relative;
        width: 100%;
        padding: 15px 20px 20px;
        overflow-x: auto;
    }

    .db-chart {
        display: block;
        width: 100%;
        min-width: 420px;
        height: auto;
        overflow: visible;
        font-family: inherit;
    }

    .db-chart-axis {
        stroke: #dce1e9;
        stroke-width: 1;
    }

    .db-chart-gridline {
        stroke: #e9edf2;
        stroke-width: 1;
        stroke-dasharray: 5 5;
    }

    .db-chart-label {
        fill: #8490a3;
        font-size: 11px;
        font-weight: 400;
    }

    .db-chart-line {
        fill: none;
        stroke: #d65c43;
        stroke-width: 2.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .db-chart-point {
        fill: #ffffff;
        stroke: #d65c43;
        stroke-width: 2;
        cursor: pointer;
    }

    .db-chart-point:hover,
    .db-chart-point:focus {
        fill: #d65c43;
        stroke: #ffffff;
        stroke-width: 2;
        outline: none;
    }

    .db-chart-tooltip {
        position: fixed;
        z-index: 9999;
        pointer-events: none;
        padding: 10px 14px;
        border-radius: 8px;
        background: #293548;
        color: #ffffff;
        font-size: 12px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, .15);
        white-space: nowrap;
    }

    .db-chart-tooltip[hidden] {
        display: none;
    }

    /* ==================== ĐƠN CHỜ XÁC NHẬN ==================== */

    .db-pending-panel {
        display: flex;
        flex-direction: column;
    }

    .db-pending-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 13px 20px;
        background: #f8fafc;
        border-bottom: 1px solid var(--db-border);
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
    }

    .db-pending-list {
        flex: 1;
        max-height: 310px;
        overflow-y: auto;
        scrollbar-width: thin;
    }

    .db-pending-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 20px;
        border-bottom: 1px solid #eef0f4;
        color: var(--db-text);
        text-decoration: none;
        transition: .2s;
    }

    .db-pending-row:last-child {
        border-bottom: none;
    }

    .db-pending-row:hover {
        background: #fffaf7;
        color: var(--db-text);
        text-decoration: none;
    }

    .db-order-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        flex: 1;
    }

    .db-order-icon {
        width: 39px;
        height: 39px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff1e6;
        color: var(--db-primary);
        border-radius: 9px;
        font-size: 15px;
    }

    .db-order-code {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: var(--db-primary);
    }

    .db-order-date {
        display: block;
        font-size: 11px;
        color: var(--db-muted);
        margin-top: 4px;
        overflow-wrap: anywhere;
    }

    .db-pending-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 20px;
        background: #fff4dc;
        color: #b45309;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .db-pending-status::before {
        content: '';
        width: 6px;
        height: 6px;
        background: currentColor;
        border-radius: 50%;
    }

    .db-order-arrow {
        font-size: 11px;
        color: #a1aaba;
    }

    /* ==================== TOP KHÁCH HÀNG VÀ MÓN ĂN ==================== */

    .db-tops-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
        margin-bottom: 24px;
    }

    .db-top-heading {
        display: grid;
        grid-template-columns: 45px minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        padding: 13px 22px;
        background: #f8fafc;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        border-bottom: 1px solid var(--db-border);
    }

    .db-top-heading span:last-child {
        text-align: right;
    }

    .db-top-list {
        padding: 0 22px;
    }

    .db-top-row {
        display: grid;
        grid-template-columns: 45px minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        min-height: 67px;
        padding: 13px 0;
        border-bottom: 1px solid #eef0f4;
    }

    .db-top-row:last-child {
        border-bottom: none;
    }

    .db-rank {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 31px;
        height: 31px;
        border-radius: 8px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 13px;
        font-weight: 700;
    }

    .db-rank-first {
        background: #fff1cc;
        color: #a16207;
    }

    .db-rank-second {
        background: #e8edf5;
        color: #475569;
    }

    .db-rank-third {
        background: #fce8dc;
        color: #b45309;
    }

    .db-top-name {
        min-width: 0;
        font-size: 13px;
        font-weight: 600;
        color: var(--db-text);
        overflow-wrap: anywhere;
    }

    .db-top-value {
        font-size: 13px;
        font-weight: 700;
        color: var(--db-primary);
        text-align: right;
        white-space: nowrap;
    }

    .db-quantity {
        color: #2563eb;
        background: #edf4ff;
        padding: 5px 10px;
        border-radius: 7px;
        font-size: 12px;
    }

    /* ==================== TRẠNG THÁI TRỐNG ==================== */

    .db-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 10px;
        padding: 45px 18px;
        color: #94a3b8;
        text-align: center;
        font-size: 13px;
    }

    .db-empty i {
        font-size: 28px;
        color: #cbd5e1;
    }

    /* ==================== TRẠNG THÁI CẬP NHẬT ==================== */

    .db-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
        color: #8490a3;
        font-size: 12px;
    }

    .db-live-dot {
        width: 8px;
        height: 8px;
        background: #22c55e;
        border-radius: 50%;
        box-shadow: 0 0 0 4px rgba(34, 197, 94, .12);
    }

    .db-live-dot.is-error {
        background: #dc2626;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, .12);
    }

    /* ==================== RESPONSIVE ==================== */

    @media (max-width: 1250px) {
        .db-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 1050px) {
        .db-main-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .db-header {
            align-items: flex-start;
        }
    }

    @media (max-width: 768px) {
        .db-header {
            padding: 18px;
        }

        .db-header h1 {
            font-size: 19px;
        }

        .db-tops-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .db-stat-grid {
            gap: 12px;
        }

        .db-stat-card {
            padding: 16px 13px;
            gap: 10px;
        }

        .db-stat-icon {
            width: 40px;
            height: 40px;
            font-size: 17px;
        }

        .db-stat-label {
            font-size: 12px;
        }

        .db-stat-value {
            font-size: 21px;
        }

        .db-panel-header {
            padding: 17px;
        }

        .db-chart-wrapper {
            padding: 15px 12px;
        }
    }

    @media (max-width: 480px) {
        .db-date-filter {
            width: 100%;
        }

        .db-date-group {
            width: 100%;
        }

        .db-date-group label {
            width: 30px;
        }

        .db-date-input {
            flex: 1;
            min-width: 0;
        }

        .db-filter-button {
            width: 100%;
        }

        .db-stat-card {
            flex-direction: column;
            gap: 8px;
        }

        .db-stat-value {
            font-size: 19px;
        }

        .db-panel-title {
            font-size: 14px;
        }

        .db-pending-row {
            padding: 13px;
            gap: 8px;
        }

        .db-order-icon {
            width: 32px;
            height: 32px;
        }

        .db-order-arrow {
            display: none;
        }

        .db-top-list {
            padding: 0 15px;
        }

        .db-top-heading {
            padding: 12px 15px;
        }

        .db-top-row,
        .db-top-heading {
            grid-template-columns: 32px minmax(0, 1fr) auto;
            gap: 9px;
        }
    }
</style>

<div
    class="admin-page db-page"
    id="adminDashboard"
    data-stats-url="{{ route('admin.dashboard.stats') }}"
    data-order-base-url="{{ route('admin.orders.index') }}"
    data-initial-daily-orders="{{ json_encode($stats['daily'], JSON_THROW_ON_ERROR) }}"
    data-events-port="{{ config('dashboard.events_enabled') ? config('dashboard.events_port') : '' }}"
>

    <!-- ==================== TIÊU ĐỀ VÀ BỘ LỌC ==================== -->

    <section class="db-header">

        <div>
            <h1>TỔNG QUAN QUẢN LÝ</h1>
        </div>

        <form class="db-date-filter" id="dashboardDateFilter">

            <div class="db-date-group">
                <label for="date-from">Từ</label>

                <input
                    class="db-date-input"
                    id="date-from"
                    name="from"
                    type="date"
                    value="{{ $dateFrom }}"
                    required
                >
            </div>

            <div class="db-date-group">
                <label for="date-to">Đến</label>

                <input
                    class="db-date-input"
                    id="date-to"
                    name="to"
                    type="date"
                    value="{{ $dateTo }}"
                    required
                >
            </div>

            <button
                type="submit"
                class="db-filter-button"
                id="dashboardFilterButton"
            >
                <i class="fa-solid fa-filter"></i>
                Lọc dữ liệu
            </button>

            <button type="button" class="db-filter-button db-refresh-button" id="dashboardRefreshButton">
                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                Làm mới
            </button>

        </form>

    </section>

    <!-- ==================== THỐNG KÊ TỔNG QUAN ==================== -->

    <section class="db-stat-grid" aria-label="Thống kê tổng quan">

        <!-- DOANH THU -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-green">
                <i class="fa-solid fa-sack-dollar"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Doanh thu đã giao
                </p>

                <strong class="db-stat-value" id="dashboardRevenue">
                    {{ number_format($stats['revenue'], 0, ',', '.') }}đ
                </strong>

                <small class="db-stat-description">
                    Doanh thu đơn đã giao
                </small>

            </div>

        </article>

        <!-- CHỜ XÁC NHẬN -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-orange">
                <i class="fa-regular fa-clock"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Chờ xác nhận
                </p>

                <strong class="db-stat-value" id="dashboardPending">
                    {{ $stats['pending'] }}
                </strong>

                <small class="db-stat-description">
                    Đơn hàng cần xử lý
                </small>

            </div>

        </article>

        <!-- TỔNG ĐƠN HÀNG -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-blue">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Tổng đơn hàng
                </p>

                <strong class="db-stat-value" id="dashboardTotal">
                    {{ $stats['total'] }}
                </strong>

                <small class="db-stat-description">
                    Tổng số đơn trong kỳ
                </small>

            </div>

        </article>

        <!-- TỈ LỆ HỦY -->

        <article class="db-stat-card">

            <div class="db-stat-icon db-icon-red">
                <i class="fa-regular fa-circle-xmark"></i>
            </div>

            <div class="db-stat-content">

                <p class="db-stat-label">
                    Tỉ lệ hủy đơn
                </p>

                <strong class="db-stat-value" id="dashboardCancelled">
                    {{ number_format($stats['cancellationRate'], 1, ',', '.') }}%
                </strong>

                <small class="db-stat-description">
                    Tỉ lệ đơn bị hủy
                </small>

            </div>

        </article>

    </section>

    <!-- ==================== BIỂU ĐỒ VÀ ĐƠN CHỜ XÁC NHẬN ==================== -->

    <section class="db-main-grid">

        <!-- BIỂU ĐỒ ĐƠN HÀNG -->

        <article class="db-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        <i class="fa-solid fa-chart-line"></i>
                        THỐNG KÊ ĐƠN HÀNG
                    </h2>

                    <small class="db-panel-description">
                        Số lượng đơn hàng theo từng ngày
                    </small>

                </div>

                <div class="db-chart-range">

                    <i class="fa-regular fa-calendar"></i>

                    <span id="dashboardChartRange">
                        {{ \Carbon\Carbon::parse($dateFrom)->format('d/m') }}
                        -
                        {{ \Carbon\Carbon::parse($dateTo)->format('d/m') }}
                    </span>

                </div>

            </div>

            <div class="db-chart-summary">

                <div>

                    <strong class="db-chart-total" id="dbChartTotal">
                        {{ $stats['total'] }}
                    </strong>

                    <small class="db-chart-caption">
                        Tổng đơn hàng trong kỳ
                    </small>

                </div>

                <div class="db-chart-legend">
                    <span class="db-legend-dot"></span>
                    Số đơn hàng
                </div>

            </div>

            <div class="db-chart-wrapper">

                <svg
                    id="ordersChart"
                    class="db-chart"
                    viewBox="0 0 760 300"
                    role="img"
                    aria-label="Biểu đồ số lượng đơn hàng theo ngày"
                ></svg>

            </div>

        </article>

        <!-- ĐƠN HÀNG CHỜ XÁC NHẬN -->

        <article class="db-panel db-pending-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        <i class="fa-regular fa-clock"></i>
                        CHỜ XÁC NHẬN
                    </h2>

                    <small class="db-panel-description">
                        Đơn hàng cần được xử lý
                    </small>

                </div>

                <a
                    class="db-view-all"
                    href="{{ route('admin.orders.index', ['status' => 0]) }}"
                >
                    Xem tất cả
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

            <div class="db-pending-heading">
                <span>Thông tin đơn</span>
                <span>Trạng thái</span>
            </div>

            <div class="db-pending-list" id="pendingOrdersList">

                @forelse($pendingOrders as $order)

                    <a
                        class="db-pending-row"
                        href="{{ route('admin.orders.show', $order['id']) }}"
                    >

                        <div class="db-order-left">

                            <div class="db-order-icon">
                                <i class="fa-solid fa-receipt"></i>
                            </div>

                            <div>

                                <strong class="db-order-code">
                                    {{ $order['code'] }}
                                </strong>

                                <small class="db-order-date">
                                    {{ $order['createdAt'] }}
                                </small>

                            </div>

                        </div>

                        <span class="db-pending-status">
                            Chờ xác nhận
                        </span>

                        <i class="fa-solid fa-chevron-right db-order-arrow"></i>

                    </a>

                @empty

                    <div class="db-empty">
                        <i class="fa-regular fa-circle-check"></i>
                        <span>Chưa có đơn chờ xác nhận</span>
                    </div>

                @endforelse

            </div>

        </article>

    </section>

    <!-- ==================== TOP KHÁCH HÀNG VÀ TOP MÓN ĂN ==================== -->

    <section class="db-tops-grid">

        <!-- TOP KHÁCH HÀNG -->

        <article class="db-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        <i class="fa-solid fa-trophy"></i>
                        TOP KHÁCH HÀNG
                    </h2>

                    <small class="db-panel-description">
                        Khách hàng có mức chi tiêu cao
                    </small>

                </div>

            </div>

            <div class="db-top-heading">
                <span>Hạng</span>
                <span>Khách hàng</span>
                <span>Chi tiêu</span>
            </div>

            <div class="db-top-list" id="topCustomersList">

                @forelse($topCustomers as $index => $customer)

                    @php
                        $rankClass = match($index) {
                            0 => 'db-rank-first',
                            1 => 'db-rank-second',
                            2 => 'db-rank-third',
                            default => '',
                        };
                    @endphp

                    <div class="db-top-row">

                        <span class="db-rank {{ $rankClass }}">
                            {{ $index + 1 }}
                        </span>

                        <strong class="db-top-name">
                            {{ $customer['name'] }}
                        </strong>

                        <span class="db-top-value">
                            {{ $customer['spent'] }}
                        </span>

                    </div>

                @empty

                    <div class="db-empty">
                        <i class="fa-solid fa-users"></i>
                        <span>Chưa có dữ liệu khách hàng</span>
                    </div>

                @endforelse

            </div>

        </article>

        <!-- TOP MÓN ĂN -->

        <article class="db-panel">

            <div class="db-panel-header">

                <div>

                    <h2 class="db-panel-title">
                        <i class="fa-solid fa-fire"></i>
                        TOP MÓN ĂN
                    </h2>

                    <small class="db-panel-description">
                        Những món ăn được đặt nhiều
                    </small>

                </div>

            </div>

            <div class="db-top-heading">
                <span>Hạng</span>
                <span>Món ăn</span>
                <span>Số lượng</span>
            </div>

            <div class="db-top-list" id="topFoodsList">

                @forelse($topFoods as $index => $food)

                    @php
                        $rankClass = match($index) {
                            0 => 'db-rank-first',
                            1 => 'db-rank-second',
                            2 => 'db-rank-third',
                            default => '',
                        };
                    @endphp

                    <div class="db-top-row">

                        <span class="db-rank {{ $rankClass }}">
                            {{ $index + 1 }}
                        </span>

                        <strong class="db-top-name">
                            {{ $food['name'] }}
                        </strong>

                        <span class="db-top-value db-quantity">
                            {{ $food['quantity'] }} phần
                        </span>

                    </div>

                @empty

                    <div class="db-empty">
                        <i class="fa-solid fa-utensils"></i>
                        <span>Chưa có dữ liệu món ăn</span>
                    </div>

                @endforelse

            </div>

        </article>

    </section>

    <!-- ==================== THÔNG TIN CẬP NHẬT ==================== -->

    <div class="db-footer" role="status">

        <span class="db-live-dot" id="dbLiveDot" aria-hidden="true"></span>

        <span id="dbLiveStatus">
            @if (config('dashboard.events_enabled'))
                Đang kết nối cập nhật số liệu
            @endif
        </span>

        <span id="dbRefreshError" hidden>Chưa thể tải số liệu mới</span>

        <span id="dbLastUpdated">
            Cập nhật lúc: {{ now()->format('H:i:s') }}
        </span>

    </div>

    <!-- TOOLTIP BIỂU ĐỒ -->

    <div
        class="db-chart-tooltip"
        id="dbChartTooltip"
        hidden
    ></div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ==================== KHAI BÁO ====================

        const dashboard = document.getElementById('adminDashboard');
        const { statsUrl, orderBaseUrl, initialDailyOrders, eventsPort } = dashboard.dataset;

        const form = document.getElementById('dashboardDateFilter');

        const fromInput = document.getElementById('date-from');

        const toInput = document.getElementById('date-to');

        const filterButton =
            document.getElementById('dashboardFilterButton');

        const refreshButton = document.getElementById('dashboardRefreshButton');
        const refreshError = document.getElementById('dbRefreshError');
        const tooltip =
            document.getElementById('dbChartTooltip');

        let appliedFrom = fromInput.value;

        let appliedTo = toInput.value;

        let activeRequest = null;

        let requestVersion = 0;

        let refreshQueued = false;
        let orderEvents = null;

        // ==================== ĐỊNH DẠNG DỮ LIỆU ====================

        function formatCurrency(value) {

            return new Intl.NumberFormat('vi-VN')
                .format(Number(value) || 0) + 'đ';

        }

        function formatDateLabel(value) {

            if (!value) return '--';

            const parts = value.split('-');

            return parts[2] + '/' + parts[1];

        }

        function setText(id, value) {

            const element = document.getElementById(id);

            if (element) {
                element.textContent = value;
            }

        }

        // ==================== TẠO PHẦN TỬ HTML ====================

        function createElement(tag, className = '', text = '') {

            const element = document.createElement(tag);

            if (className) {
                element.className = className;
            }

            if (text !== '') {
                element.textContent = text;
            }

            return element;

        }

        function createEmptyState(message, iconClass) {

            const empty = createElement('div', 'db-empty');

            const icon = createElement('i', iconClass);

            const text = createElement('span', '', message);

            empty.append(icon, text);

            return empty;

        }

        // ==================== TOOLTIP BIỂU ĐỒ ====================

        function showChartTooltip(event, item) {

            tooltip.textContent =
                item.label + ': ' + item.count + ' đơn hàng';

            tooltip.hidden = false;

            const x = Math.min(
                event.clientX + 12,
                window.innerWidth - tooltip.offsetWidth - 10
            );

            const y = Math.max(
                8,
                event.clientY - tooltip.offsetHeight - 12
            );

            tooltip.style.left = x + 'px';

            tooltip.style.top = y + 'px';

        }

        function hideChartTooltip() {

            tooltip.hidden = true;

        }

        // ==================== VẼ BIỂU ĐỒ ====================

        function renderDashboardChart(dailyData) {

            const svg = document.getElementById('ordersChart');

            if (!svg) return;

            hideChartTooltip();

            const rows = Array.isArray(dailyData)
                ? dailyData.map(function (item) {

                    return {
                        label: item.label,
                        count: Math.max(0, Number(item.count) || 0)
                    };

                })
                : [];

            const left = 48;

            const right = 730;

            const top = 20;

            const bottom = 248;

            const chartHeight = bottom - top;

            const ns = 'http://www.w3.org/2000/svg';

            svg.replaceChildren();

            function createSvg(name, attributes = {}) {

                const element =
                    document.createElementNS(ns, name);

                Object.entries(attributes)
                    .forEach(function ([key, value]) {

                        element.setAttribute(key, value);

                    });

                return element;

            }

            // ==================== MÀU NỀN GRADIENT ====================

            const defs = createSvg('defs');

            const gradient = createSvg('linearGradient', {
                id: 'dbChartGradient',
                x1: '0%',
                y1: '0%',
                x2: '0%',
                y2: '100%'
            });

            gradient.appendChild(createSvg('stop', {
                offset: '0%',
                'stop-color': '#e98257',
                'stop-opacity': '.28'
            }));

            gradient.appendChild(createSvg('stop', {
                offset: '100%',
                'stop-color': '#e98257',
                'stop-opacity': '.02'
            }));

            defs.appendChild(gradient);

            svg.appendChild(defs);

            // ==================== TÍNH GIÁ TRỊ TRỤC Y ====================

            const maxCount = Math.max(
                1,
                ...rows.map(item => item.count)
            );

            const step = Math.max(
                1,
                Math.ceil(maxCount / 5)
            );

            const roundedMax = step * 5;

            // ==================== ĐƯỜNG LƯỚI ====================

            for (let i = 0; i <= 5; i++) {

                const y = bottom - chartHeight * i / 5;

                svg.appendChild(createSvg('line', {
                    x1: left,
                    y1: y,
                    x2: right,
                    y2: y,
                    class: i === 0
                        ? 'db-chart-axis'
                        : 'db-chart-gridline'
                }));

                const label = createSvg('text', {
                    x: left - 12,
                    y: y + 4,
                    class: 'db-chart-label',
                    'text-anchor': 'end'
                });

                label.textContent = step * i;

                svg.appendChild(label);

            }

            svg.appendChild(createSvg('line', {
                x1: left,
                y1: top,
                x2: left,
                y2: bottom,
                class: 'db-chart-axis'
            }));

            // ==================== KHÔNG CÓ DỮ LIỆU ====================

            if (rows.length === 0) {

                const emptyText = createSvg('text', {
                    x: (left + right) / 2,
                    y: (top + bottom) / 2,
                    fill: '#94a3b8',
                    'font-size': '14',
                    'text-anchor': 'middle'
                });

                emptyText.textContent =
                    'Chưa có dữ liệu trong khoảng thời gian này';

                svg.appendChild(emptyText);

                return;

            }

            // ==================== TỌA ĐỘ DỮ LIỆU ====================

            const points = rows.map(function (item, index) {

                const x = rows.length === 1
                    ? (left + right) / 2
                    : left
                        + (right - left)
                        * index
                        / (rows.length - 1);

                const y = bottom
                    - chartHeight
                    * item.count
                    / roundedMax;

                return {
                    x: x,
                    y: y,
                    item: item
                };

            });

            // ==================== VÙNG MÀU DƯỚI BIỂU ĐỒ ====================

            const first = points[0];

            const last = points[points.length - 1];

            if (points.length > 1) {

                const areaPath = [
                    'M ' + first.x + ' ' + bottom,
                    ...points.map(function (point) {
                        return 'L ' + point.x + ' ' + point.y;
                    }),
                    'L ' + last.x + ' ' + bottom,
                    'Z'
                ].join(' ');

                svg.appendChild(createSvg('path', {
                    d: areaPath,
                    fill: 'url(#dbChartGradient)'
                }));

            }

            // ==================== ĐƯỜNG BIỂU DIỄN ====================

            svg.appendChild(createSvg('polyline', {
                points: points.map(function (point) {
                    return point.x + ',' + point.y;
                }).join(' '),
                class: 'db-chart-line'
            }));

            // ==================== ĐIỂM DỮ LIỆU ====================

            points.forEach(function (point) {

                const circle = createSvg('circle', {
                    cx: point.x,
                    cy: point.y,
                    r: rows.length > 30 ? 2.5 : 4.5,
                    class: 'db-chart-point',
                    tabindex: '0',
                    'aria-label':
                        point.item.label + ': '
                        + point.item.count + ' đơn hàng'
                });

                const title = createSvg('title');

                title.textContent =
                    point.item.label + ': '
                    + point.item.count + ' đơn hàng';

                circle.appendChild(title);

                circle.addEventListener('mouseenter', function (event) {

                    circle.setAttribute('r', '6');

                    showChartTooltip(event, point.item);

                });

                circle.addEventListener('mousemove', function (event) {

                    showChartTooltip(event, point.item);

                });

                circle.addEventListener('mouseleave', function () {

                    circle.setAttribute(
                        'r',
                        rows.length > 30 ? '2.5' : '4.5'
                    );

                    hideChartTooltip();

                });

                svg.appendChild(circle);

            });

            // ==================== NHÃN NGÀY ====================

            const labelIndexes = rows.length <= 10

                ? rows.map((_, index) => index)

                : [...new Set(
                    Array.from({ length: 8 }, function (_, index) {

                        return Math.round(
                            index * (rows.length - 1) / 7
                        );

                    })
                )];

            labelIndexes.forEach(function (index) {

                const point = points[index];

                if (!point) return;

                const label = createSvg('text', {
                    x: point.x,
                    y: bottom + 24,
                    class: 'db-chart-label',
                    'text-anchor': 'middle'
                });

                label.textContent = point.item.label;

                svg.appendChild(label);

            });

        }

        // ==================== HIỂN THỊ TOP ====================

        function renderTopList(elementId, rows, type) {

            const container =
                document.getElementById(elementId);

            if (!container) return;

            container.replaceChildren();

            rows = Array.isArray(rows) ? rows : [];

            if (rows.length === 0) {

                container.appendChild(createEmptyState(

                    type === 'customer'
                        ? 'Chưa có dữ liệu khách hàng'
                        : 'Chưa có dữ liệu món ăn',

                    type === 'customer'
                        ? 'fa-solid fa-users'
                        : 'fa-solid fa-utensils'

                ));

                return;

            }

            rows.forEach(function (row, index) {

                const item = createElement('div', 'db-top-row');

                let rankClass = 'db-rank';

                if (index === 0) {

                    rankClass += ' db-rank-first';

                } else if (index === 1) {

                    rankClass += ' db-rank-second';

                } else if (index === 2) {

                    rankClass += ' db-rank-third';

                }

                const rank = createElement(
                    'span',
                    rankClass,
                    index + 1
                );

                const name = createElement(
                    'strong',
                    'db-top-name',
                    row.name ?? 'Không xác định'
                );

                const value = createElement(

                    'span',

                    type === 'customer'
                        ? 'db-top-value'
                        : 'db-top-value db-quantity',

                    type === 'customer'
                        ? row.spent
                        : row.quantity + ' phần'

                );

                item.append(rank, name, value);

                container.appendChild(item);

            });

        }

        // ==================== HIỂN THỊ ĐƠN CHỜ XÁC NHẬN ====================

        function renderPendingOrders(rows) {

            const container =
                document.getElementById('pendingOrdersList');

            if (!container) return;

            container.replaceChildren();

            rows = Array.isArray(rows) ? rows : [];

            if (rows.length === 0) {

                container.appendChild(createEmptyState(
                    'Chưa có đơn chờ xác nhận',
                    'fa-regular fa-circle-check'
                ));

                return;

            }

            rows.forEach(function (order) {

                const link = createElement(
                    'a',
                    'db-pending-row'
                );

                link.href = orderBaseUrl
                    + '/'
                    + encodeURIComponent(order.id);

                const left = createElement(
                    'div',
                    'db-order-left'
                );

                const iconWrapper = createElement(
                    'div',
                    'db-order-icon'
                );

                iconWrapper.appendChild(createElement(
                    'i',
                    'fa-solid fa-receipt'
                ));

                const details = createElement('div');

                const code = createElement(
                    'strong',
                    'db-order-code',
                    order.code
                );

                const createdAt = createElement(
                    'small',
                    'db-order-date',
                    order.createdAt
                );

                details.append(code, createdAt);

                left.append(iconWrapper, details);

                const status = createElement(
                    'span',
                    'db-pending-status',
                    'Chờ xác nhận'
                );

                const arrow = createElement(
                    'i',
                    'fa-solid fa-chevron-right db-order-arrow'
                );

                link.append(left, status, arrow);

                container.appendChild(link);

            });

        }

        // ==================== CẬP NHẬT THỐNG KÊ ====================

        function renderDashboard(stats, from, to) {

            setText(
                'dashboardRevenue',
                formatCurrency(stats.revenue)
            );

            setText(
                'dashboardPending',
                stats.pending
            );

            setText(
                'dashboardTotal',
                stats.total
            );

            setText(
                'dbChartTotal',
                stats.total
            );

            setText(
                'dashboardCancelled',
                (Number(stats.cancellationRate) || 0)
                    .toFixed(1)
                    .replace('.', ',') + '%'
            );

            setText(
                'dashboardChartRange',
                formatDateLabel(from)
                    + ' - '
                    + formatDateLabel(to)
            );

            renderDashboardChart(stats.daily);

            renderTopList(
                'topCustomersList',
                stats.topCustomers,
                'customer'
            );

            renderTopList(
                'topFoodsList',
                stats.topFoods,
                'food'
            );

            renderPendingOrders(stats.pendingOrders);

        }

        // ==================== HIỂN THỊ THỜI GIAN CẬP NHẬT ====================

        function updateLastRefresh() {

            const time = new Intl.DateTimeFormat('vi-VN', {
                timeZone: 'Asia/Ho_Chi_Minh',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(new Date());

            setText(
                'dbLastUpdated',
                'Cập nhật lúc: ' + time
            );

            refreshError.hidden = true;

        }

        function showRefreshError() {

            refreshError.hidden = false;

        }

        // ==================== KIỂM TRA THỜI GIAN ====================

        function validateDateRange() {

            fromInput.setCustomValidity('');

            toInput.setCustomValidity('');

            if (fromInput.value) {

                toInput.min = fromInput.value;

            } else {

                toInput.removeAttribute('min');

            }

            if (!fromInput.value || !toInput.value) {
                return false;
            }

            if (fromInput.value > toInput.value) {

                toInput.setCustomValidity(
                    'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.'
                );

                return false;

            }

            return true;

        }

        fromInput.addEventListener(
            'change',
            validateDateRange
        );

        toInput.addEventListener(
            'change',
            validateDateRange
        );

        // ==================== TẢI DỮ LIỆU AJAX ====================

        async function loadDashboard(from, to, manual = false) {

            // Hủy yêu cầu cũ khi người dùng lọc lại
            if (activeRequest) {
                activeRequest.abort();
            }

            const controller = new AbortController();

            activeRequest = controller;

            const currentVersion = ++requestVersion;
            refreshButton.disabled = true;

            if (manual) {

                filterButton.disabled = true;

                filterButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Đang lọc...';

            }

            try {

                const params = new URLSearchParams({
                    from: from,
                    to: to
                });

                const response = await fetch(
                    statsUrl + '?' + params.toString(),
                    {
                        method: 'GET',

                        headers: {
                            Accept: 'application/json'
                        },

                        credentials: 'same-origin',

                        cache: 'no-store',

                        signal: controller.signal
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.stats) {

                    throw new Error(
                        data.message
                        || 'Không thể tải dữ liệu thống kê.'
                    );

                }

                // Không cho dữ liệu cũ ghi đè bộ lọc mới
                if (currentVersion !== requestVersion) {
                    return;
                }

                renderDashboard(data.stats, from, to);

                appliedFrom = from;

                appliedTo = to;

                updateLastRefresh();

            } catch (error) {

                if (
                    error.name === 'AbortError'
                    || currentVersion !== requestVersion
                ) {
                    return;
                }

                showRefreshError();

                if (manual) {

                    if (typeof showSiteToast === 'function') {

                        showSiteToast(
                            error.message,
                            'error'
                        );

                    } else {

                        alert(error.message);

                    }

                }

            } finally {

                if (currentVersion === requestVersion) {

                    activeRequest = null;


                    filterButton.disabled = false;

                    refreshButton.disabled = false;
                    filterButton.innerHTML =
                        '<i class="fa-solid fa-filter"></i> Lọc dữ liệu';

                    if (refreshQueued) {
                        refreshQueued = false;
                        refreshDashboard();
                    }

                }

            }

        }

        // ==================== LỌC THEO NGÀY ====================

        form.addEventListener('submit', function (event) {

            event.preventDefault();

            if (!validateDateRange()) {

                form.reportValidity();

                return;

            }

            loadDashboard(
                fromInput.value,
                toInput.value,
                true
            );

        });

        // ==================== KHỞI TẠO ====================

        validateDateRange();

        renderDashboardChart(JSON.parse(initialDailyOrders));

        function refreshDashboard() {
            if (document.hidden) return;

            if (activeRequest) {
                refreshQueued = true;
                return;
            }

            loadDashboard(appliedFrom, appliedTo);
        }

        function setConnectionStatus(message, hasError) {
            setText('dbLiveStatus', message);
            document.getElementById('dbLiveDot')?.classList.toggle('is-error', hasError);
        }

        function connectToOrderEvents() {
            if (!eventsPort || (orderEvents && orderEvents.readyState !== EventSource.CLOSED)) return;

            const eventsUrl = new URL('/dashboard-events', window.location.href);
            eventsUrl.port = eventsPort;
            orderEvents = new EventSource(eventsUrl, { withCredentials: true });
            orderEvents.addEventListener('open', function () {
                setConnectionStatus('Đã kết nối cập nhật số liệu', false);
                refreshDashboard();
            });
            orderEvents.addEventListener('order-changed', refreshDashboard);
            orderEvents.addEventListener('error', function () {
                setConnectionStatus('Mất kết nối cập nhật số liệu', true);
            });
        }

        function refreshVisibleDashboard() {
            if (document.hidden) return;

            connectToOrderEvents();
            refreshDashboard();
        }

        connectToOrderEvents();
        refreshButton.addEventListener('click', refreshVisibleDashboard);
        document.addEventListener('visibilitychange', refreshVisibleDashboard);
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) refreshVisibleDashboard();
        });
        window.addEventListener('pagehide', function () {
            orderEvents?.close();
            orderEvents = null;
        });

    });
</script>

@endsection
