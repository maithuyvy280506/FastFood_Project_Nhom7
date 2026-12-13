@extends('layouts.app')
@section('content')
@php
    $title = 'Quản lý Flash Sale';
    $isAdmin = (int) session('user_role', 0) === 1;
    $oldProductIds = collect(old('product_ids', []))
        ->map(fn ($id) => (string) $id)
        ->all();
    $categories = $availableProducts
        ->pluck('category_name')
        ->filter()
        ->unique()
        ->sort()
        ->values();
@endphp
<style>
    /* ==================== CẤU HÌNH CHUNG ==================== */
    .fs-page {
        --fs-primary: #e76f38;
        --fs-primary-dark: #d65c43;
        --fs-text: #293548;
        --fs-muted: #8490a3;
        --fs-border: #e7eaf0;
        --fs-background: #f8f9fc;
        --fs-radius: 12px;
        width: 100%;
        color: var(--fs-text);
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
    }
    .fs-page *,
    .fs-page *::before,
    .fs-page *::after {
        box-sizing: border-box;
    }
    .fs-page button,
    .fs-page input,
    .fs-page select {
        font-family: inherit;
    }
    .fs-page [hidden] {
        display: none !important;
    }
    /* ==================== TIÊU ĐỀ ==================== */
.fs-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    width: 100%;
    margin: 24px 0;
    padding: 15px 24px;
    background: #ffffff;
    border: 1px solid #e7eaf0;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(30, 41, 59, 0.04);
    flex-wrap: wrap;
}
.fs-header-left {
    display: flex;
    align-items: center;
}
.fs-header h1 {
    font-family: inherit;
    font-size: var(--ff-font-title);
    font-weight: 700;
    line-height: 1.4;
    color: #293548;
    margin: 0;
}
.fs-clock {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 14px;
    font-weight: 500;
    color: #64748b;
    background: transparent;
    border: none;
    padding: 0;
}
.fs-clock i {
    color: #e76f38;
    font-size: 16px;
}
@container admin-content (max-width: 560px) {
    .fs-header {
        padding: 16px;
        gap: 10px;
    }
    .fs-header h1 {
        font-size: var(--ff-font-title);
    }
    .fs-clock {
        font-size: 12px;
    }
}
    /* ==================== THÔNG BÁO ==================== */
    .fs-alert {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 17px;
        border-radius: 9px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    .fs-alert-success {
        color: #15803d;
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
    }
    .fs-alert-error {
        color: #b91c1c;
        background: #fef2f2;
        border: 1px solid #fecaca;
    }
    .fs-alert ul {
        margin: 0;
        padding-left: 18px;
    }
    /* ==================== THỐNG KÊ ==================== */
    .fs-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .fs-stat-card {
        background: #fff;
        border: 1px solid var(--fs-border);
        border-radius: var(--fs-radius);
        padding: 19px;
        display: flex;
        align-items: center;
        gap: 15px;
        box-shadow: 0 3px 10px rgba(30, 41, 59, .03);
    }
    .fs-stat-icon {
        width: 47px;
        height: 47px;
        border-radius: 12px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }
    .fs-icon-orange {
        background: #fff1e7;
        color: #e76f38;
    }
    .fs-icon-green {
        background: #e9f9ef;
        color: #16a34a;
    }
    .fs-icon-yellow {
        background: #fff5db;
        color: #d97706;
    }
    .fs-icon-gray {
        background: #eef1f6;
        color: #64748b;
    }
    .fs-stat-label {
        font-size: var(--ff-font-small);
        font-weight: 500;
        color: var(--fs-muted);
        margin-bottom: 3px;
    }
    .fs-stat-number {
        font-size: var(--ff-font-metric);
        font-weight: 700;
        color: var(--fs-text);
        line-height: 1.3;
    }
    /* ==================== PANEL ==================== */
    .fs-panel {
        background: #fff;
        border: 1px solid var(--fs-border);
        border-radius: var(--fs-radius);
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
        overflow: hidden;
        margin-bottom: 24px;
    }
    .fs-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 21px 24px;
        border-bottom: 1px solid var(--fs-border);
        flex-wrap: wrap;
    }
    .fs-panel-title {
        margin: 0 0 4px;
        font-size: var(--ff-font-heading);
        font-weight: 700;
        color: var(--fs-text);
    }
    .fs-panel-description {
        margin: 0;
        color: var(--fs-muted);
        font-size: 13px;
    }
    .fs-panel-body {
        padding: 24px;
    }
    .fs-form-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
        gap: 28px;
    }
    .fs-step-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: var(--ff-font-heading);
        font-weight: 650;
        margin: 0 0 17px;
    }
    .fs-step-number {
        background: #fff1e7;
        color: var(--fs-primary);
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
    }
    /* ==================== INPUT ==================== */
    .fs-input {
        display: block;
        width: 100%;
        min-width: 0;
        height: 43px;
        padding: 10px 13px;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        background: #fff;
        color: var(--fs-text);
        font-size: var(--ff-font-control);
        outline: none;
        transition: .2s;
    }
    .fs-input:focus {
        border-color: var(--fs-primary);
        box-shadow: 0 0 0 3px rgba(231, 111, 56, .10);
    }
    .fs-input::placeholder {
        color: #a1aaba;
    }
    .fs-label {
        display: block;
        font-size: var(--ff-font-text);
        font-weight: 600;
        margin-bottom: 7px;
        color: #465367;
    }
    .fs-field {
        margin-bottom: 18px;
        min-width: 0;
    }
    .fs-help {
        display: block;
        margin-top: 7px;
        font-size: var(--ff-font-small);
        color: var(--fs-muted);
    }
    .fs-field-error {
        color: #dc2626;
        font-size: 12px;
        margin-top: 5px;
        display: block;
    }
    /* ==================== DANH SÁCH CHỌN MÓN ==================== */
    .fs-product-tools {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 145px;
        gap: 10px;
        margin-bottom: 13px;
    }
    .fs-search-wrapper {
        position: relative;
    }
    .fs-search-wrapper i {
        position: absolute;
        left: 13px;
        top: 15px;
        font-size: 13px;
        color: #98a2b3;
    }
    .fs-search-wrapper input {
        padding-left: 35px;
    }
    .fs-product-picker {
        border: 1px solid var(--fs-border);
        border-radius: 10px;
        overflow: hidden;
    }
    .fs-picker-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        background: #f8fafc;
        padding: 12px 15px;
        border-bottom: 1px solid var(--fs-border);
    }
    .fs-check-all-label {
        display: flex;
        align-items: center;
        gap: 9px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
    }
    .fs-checkbox {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        accent-color: var(--fs-primary);
        cursor: pointer;
        margin: 0;
    }
    .fs-selected-count {
        background: #fff0e6;
        color: #d65c43;
        border-radius: 20px;
        padding: 4px 11px;
        font-size: 12px;
        font-weight: 600;
    }
    .fs-product-list {
        max-height: 405px;
        min-height: 160px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #d8dde5 transparent;
    }
    .fs-product-option {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 15px;
        border-bottom: 1px solid #f0f2f5;
        cursor: pointer;
        transition: .15s;
    }
    .fs-product-option:last-child {
        border-bottom: none;
    }
    .fs-product-option:hover {
        background: #fffaf5;
    }
    .fs-product-option.is-selected {
        background: #fff5ed;
    }
    .fs-product-option.is-locked {
        background: #f8fafc;
        cursor: not-allowed;
        opacity: .68;
    }
    .fs-product-option.is-locked input {
        cursor: not-allowed;
    }
    .fs-product-image {
        width: 52px;
        height: 52px;
        border-radius: 8px;
        object-fit: cover;
        background: #f1f3f5;
        flex-shrink: 0;
    }
    .fs-product-info {
        min-width: 0;
        flex: 1;
    }
    .fs-product-name {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.5;
        color: var(--fs-text);
    }
    .fs-product-category {
        display: block;
        color: var(--fs-muted);
        font-size: var(--ff-font-badge);
        margin-top: 3px;
    }
    .fs-product-price {
        white-space: nowrap;
        font-size: 13px;
        font-weight: 650;
        color: var(--fs-primary-dark);
    }
    .fs-locked-label {
        display: block;
        font-size: var(--ff-font-badge);
        font-weight: 500;
        color: #b45309;
        margin-top: 3px;
    }
    .fs-product-empty {
        padding: 32px 15px;
        text-align: center;
        font-size: 13px;
        color: var(--fs-muted);
    }
    /* ==================== HÌNH THỨC GIẢM GIÁ ==================== */
    .fs-discount-types {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    .fs-type-option {
        position: relative;
        display: block;
        cursor: pointer;
        min-width: 0;
    }
    .fs-type-option input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
    }
    .fs-type-box {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid #dce1e9;
        border-radius: 9px;
        min-height: 48px;
        padding: 12px;
        font-size: var(--ff-font-control);
        font-weight: 600;
        color: #64748b;
        transition: .2s;
    }
    .fs-type-option input:checked + .fs-type-box {
        border-color: var(--fs-primary);
        background: #fff4eb;
        color: var(--fs-primary-dark);
    }
    .fs-type-option input:focus-visible + .fs-type-box {
        outline: 2px solid var(--fs-primary);
        outline-offset: 2px;
    }
    .fs-value-wrapper {
        position: relative;
    }
    .fs-value-wrapper input {
        padding-right: 60px;
    }
    .fs-value-unit {
        position: absolute;
        right: 15px;
        top: 12px;
        font-size: 13px;
        font-weight: 700;
        color: var(--fs-muted);
    }
    .fs-time-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .fs-information {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #f5f8fd;
        border: 1px solid #e2e8f3;
        border-radius: 9px;
        color: #64748b;
        padding: 13px;
        font-size: 12px;
    }
    .fs-information i {
        color: #4b79c3;
        margin-top: 3px;
    }
    /* ==================== XEM TRƯỚC GIÁ ==================== */
    .fs-preview {
        margin-top: 25px;
        border: 1px solid var(--fs-border);
        border-radius: 10px;
        overflow: hidden;
    }
    .fs-preview-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 14px 17px;
        background: #f8fafc;
        border-bottom: 1px solid var(--fs-border);
    }
    .fs-preview-title {
        font-size: var(--ff-font-heading);
        font-weight: 650;
    }
    .fs-preview-count {
        color: var(--fs-muted);
        font-size: var(--ff-font-small);
    }
    .fs-preview-scroll {
        max-height: 280px;
        overflow: auto;
    }
    .fs-preview-table {
        width: 100%;
        border-collapse: collapse;
        font-size: var(--ff-font-table);
    }
    .fs-preview-table th {
        padding: 12px 17px;
        text-align: left;
        background: #fff;
        color: #64748b;
        font-size: var(--ff-font-table);
        font-weight: 600;
        border-bottom: 1px solid var(--fs-border);
        white-space: nowrap;
    }
    .fs-preview-table td {
        padding: 12px 17px;
        border-bottom: 1px solid #f0f2f5;
    }
    .fs-preview-table tr:last-child td {
        border-bottom: none;
    }
    .fs-preview-sale-price {
        color: #d65c43;
        font-weight: 700;
    }
    .fs-preview-invalid {
        color: #dc2626;
        font-size: 12px;
        font-weight: 600;
    }
    .fs-preview-empty {
        padding: 22px !important;
        text-align: center;
        color: var(--fs-muted);
    }
    /* ==================== NÚT THAO TÁC ==================== */
    .fs-form-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding-top: 23px;
        flex-wrap: wrap;
    }
    .fs-action-note {
        font-size: 12px;
        color: var(--fs-muted);
    }
    .fs-button-group {
        display: flex;
        gap: 10px;
    }
    .fs-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 11px 19px;
        min-height: 43px;
        border-radius: 8px;
        font-size: var(--ff-font-control);
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
    }
    .fs-button-primary {
        color: #fff;
        border: none;
        background: linear-gradient(100deg, #d65c43, #ef9749);
        box-shadow: 0 4px 10px rgba(214, 92, 67, .16);
    }
    .fs-button-primary:hover:not(:disabled) {
        filter: brightness(.96);
        transform: translateY(-1px);
    }
    .fs-button-primary:disabled {
        background: #d5d9e1;
        cursor: not-allowed;
        box-shadow: none;
    }
    .fs-button-secondary {
        color: #64748b;
        background: #fff;
        border: 1px solid #dce1e9;
    }
    .fs-button-secondary:hover {
        background: #f8fafc;
    }
    /* ==================== BẢNG DANH SÁCH FLASH SALE ==================== */
    .fs-table-toolbar {
        padding: 17px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        flex-wrap: wrap;
        border-bottom: 1px solid var(--fs-border);
    }
    .fs-filter-tabs {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }
    .fs-filter-button {
        padding: 8px 12px;
        background: transparent;
        color: #64748b;
        border: 1px solid transparent;
        border-radius: 7px;
        font-size: var(--ff-font-control);
        font-weight: 600;
        cursor: pointer;
    }
    .fs-filter-button.is-active {
        background: #fff0e6;
        border-color: #ffdfca;
        color: #d65c43;
    }
    .fs-table-search {
        width: 240px;
        max-width: 100%;
    }
    .fs-table-scroll {
        overflow-x: auto;
    }
    .fs-table {
        width: 100%;
        min-width: 870px;
        border-collapse: collapse;
        font-size: var(--ff-font-table);
    }
    .fs-table th {
        padding: 15px 18px;
        text-align: left;
        font-size: var(--ff-font-table);
        font-weight: 650;
        color: #68758a;
        background: #f8fafc;
        border-bottom: 1px solid var(--fs-border);
        white-space: nowrap;
    }
    .fs-table td {
        padding: 16px 18px;
        border-bottom: 1px solid #edf0f4;
        vertical-align: middle;
    }
    .fs-table tbody tr:hover {
        background: #fcfcfd;
    }
    .fs-table-product {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .fs-table-image {
        width: 48px;
        height: 48px;
        object-fit: cover;
        border-radius: 8px;
        background: #f1f3f5;
        flex-shrink: 0;
    }
    .fs-table-product-name {
        font-size: var(--ff-font-table);
        font-weight: 650;
    }
    .fs-table-category {
        display: block;
        color: var(--fs-muted);
        font-size: 11px;
        margin-top: 4px;
    }
    .fs-discount-tag {
        display: inline-flex;
        padding: 5px 10px;
        border-radius: 6px;
        background: #fff0e8;
        color: #e06433;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .fs-discount-tag-fixed {
        background: #edf4ff;
        color: #3567b7;
    }
    .fs-original-price {
        font-size: 12px;
        color: #8793a5;
    }
    .fs-current-price {
        display: block;
        font-weight: 700;
        color: #d65c43;
        white-space: nowrap;
    }
    .fs-time-text {
        white-space: nowrap;
        font-size: 12px;
        line-height: 1.8;
    }
    .fs-time-label {
        color: var(--fs-muted);
        font-size: var(--ff-font-badge);
    }
    /* ==================== TRẠNG THÁI ==================== */
    .fs-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: var(--ff-font-badge);
        font-weight: 650;
        white-space: nowrap;
    }
    .fs-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }
    .fs-status-active {
        background: #e9f9ef;
        color: #15803d;
    }
    .fs-status-upcoming {
        background: #fff5dc;
        color: #b7790d;
    }
    .fs-status-expired {
        background: #eef1f5;
        color: #64748b;
    }
    .fs-status-inactive {
        background: #f1f3f6;
        color: #8490a3;
    }
    .fs-status-invalid {
        background: #fef2f2;
        color: #dc2626;
    }
    .fs-countdown {
        display: block;
        margin-top: 6px;
        font-size: var(--ff-font-badge);
        color: #8490a3;
        white-space: nowrap;
    }
    .fs-table-footer {
        padding: 14px 24px;
        color: var(--fs-muted);
        font-size: var(--ff-font-small);
    }
    /* ==================== RESPONSIVE ==================== */
    @media (max-width: 1100px) {
        .fs-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .fs-form-grid {
            gap: 20px;
        }
        .fs-time-grid {
            grid-template-columns: 1fr;
            gap: 0;
        }
    }
    @container admin-content (max-width: 820px) {
        .fs-form-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .fs-time-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .fs-panel-body {
            padding: 18px;
        }
    }
    @container admin-content (max-width: 760px) {
        .fs-table :is(.fs-current-price, .fs-discount-tag, .fs-status, .fs-time-text, .fs-countdown) {
            white-space: normal;
        }
        .fs-preview-table :is(th, td) {
            padding: 8px 6px;
            white-space: normal;
        }
    }
    @container admin-content (max-width: 560px) {
        .fs-header h1 {
            font-size: var(--ff-font-title);
        }
        .fs-stat-grid {
            gap: 10px;
        }
        .fs-stat-card {
            padding: 12px;
            gap: 9px;
        }
        .fs-stat-icon {
            width: 36px;
            height: 36px;
            font-size: 15px;
        }
        .fs-stat-number {
            font-size: var(--ff-font-metric);
        }
        .fs-product-tools,
        .fs-time-grid {
            grid-template-columns: 1fr;
        }
        .fs-panel-header {
            padding: 17px;
        }
        .fs-product-option {
            gap: 8px;
            padding: 11px 9px;
        }
        .fs-product-image {
            width: 43px;
            height: 43px;
        }
        .fs-button-group {
            width: 100%;
        }
        .fs-button-group .fs-button {
            flex: 1;
        }
        .fs-page :is(.fs-button, .fs-filter-button, .fs-input) {
            min-height: 44px;
        }
    }
</style>
<div class="admin-page fs-page"
     id="fsPage"
     data-default-start="{{ $defaultStartTime }}"
     data-default-end="{{ $defaultEndTime }}"
     data-server-time="{{ now()->getTimestamp() * 1000 }}">
    @include('admin.partials.food-management-tabs', [
        'activeTab' => 'flash-sales'
    ])
    <!-- ==================== TIÊU ĐỀ ==================== -->
<div class="fs-header admin-page-header">
    <div class="fs-header-left">
        <h1>QUẢN LÝ FLASH SALE</h1>
    </div>
    <div class="fs-clock">
        <i class="fa-regular fa-clock"></i>
        <span id="fsCurrentTime">--</span>
    </div>
</div>
    <!-- ==================== THÔNG BÁO ==================== -->
    @if(session('success'))
        <div class="fs-alert fs-alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="fs-alert fs-alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <!-- ==================== FORM TẠO FLASH SALE ==================== -->
    @if ($isAdmin)
    <section class="fs-panel">
        <div class="fs-panel-header">
            <div>
                <h2 class="fs-panel-title">
                    Tạo chương trình Flash Sale
                </h2>
                <p class="fs-panel-description">
                    Chọn nhiều món ăn và áp dụng chung một mức giảm giá.
                </p>
            </div>
        </div>
        <div class="fs-panel-body">
            <form
                action="{{ route('admin.flash-sales.store') }}"
                method="POST"
                id="fsCreateForm"
            >
                @csrf
                <div class="fs-form-grid">
                    <!-- ==================== CỘT CHỌN MÓN ĂN ==================== -->
                    <div>
                        <h3 class="fs-step-title">
                            <span class="fs-step-number">1</span>
                            Chọn món ăn
                        </h3>
                        <div class="fs-product-tools">
                            <div class="fs-search-wrapper">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input
                                    type="text"
                                    class="fs-input"
                                    id="fsProductSearch"
                                    placeholder="Tìm tên, mã món, danh mục..."
                                >
                            </div>
                            <select
                                class="fs-input"
                                id="fsCategoryFilter"
                            >
                                <option value="">
                                    Tất cả danh mục
                                </option>
                                @foreach($categories as $category)
                                    <option value="{{ $category }}">
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="fs-product-picker">
                            <div class="fs-picker-header">
                                <label class="fs-check-all-label">
                                    <input
                                        type="checkbox"
                                        class="fs-checkbox"
                                        id="fsSelectAll"
                                    >
                                    Chọn tất cả
                                </label>
                                <span
                                    class="fs-selected-count"
                                    id="fsSelectedCount"
                                >
                                    0 món đã chọn
                                </span>
                            </div>
                            <div class="fs-product-list">
                                @forelse($availableProducts as $product)
                                    @php
                                        $locked = $product->hasPendingFlashSale();
                                    @endphp
                                    <label
                                        class="fs-product-option {{ $locked ? 'is-locked' : '' }}"
                                        data-name="{{ $product->name }}"
                                        data-category="{{ $product->category_name }}"
                                        data-product-id="{{ $product->id_product }}"
                                    >
                                        <input
                                            type="checkbox"
                                            name="product_ids[]"
                                            class="fs-checkbox fs-product-check"
                                            value="{{ $product->id_product }}"
                                            data-name="{{ $product->name }}"
                                            data-price="{{ $product->price }}"
                                            @disabled($locked)
                                            @checked(
                                                !$locked &&
                                                in_array(
                                                    (string) $product->id_product,
                                                    $oldProductIds,
                                                    true
                                                )
                                            )
                                        >
                                        <img
                                            src="{{ $product->image }}"
                                            alt="{{ $product->name }}"
                                            class="fs-product-image"
                                            loading="lazy"
                                        >
                                        <div class="fs-product-info">
                                            <div class="fs-product-name">
                                                {{ $product->name }}
                                            </div>
                                            <span class="fs-product-category">
                                                {{ $product->category_name ?? 'Món ăn' }}
                                            </span>
                                            @if($locked)
                                                <span class="fs-locked-label">
                                                    <i class="fa-solid fa-lock"></i>
                                                    Đã có lịch Flash Sale
                                                </span>
                                            @endif
                                        </div>
                                        <span class="fs-product-price">
                                            {{ number_format($product->price, 0, ',', '.') }}đ
                                        </span>
                                    </label>
                                @empty
                                    <div class="fs-product-empty">
                                        Không có món ăn còn hàng.
                                    </div>
                                @endforelse
                                <div
                                    class="fs-product-empty"
                                    id="fsProductEmpty"
                                    hidden
                                >
                                    Không tìm thấy món ăn phù hợp.
                                </div>
                            </div>
                        </div>
                        @error('product_ids')
                            <small class="fs-field-error">
                                {{ $message }}
                            </small>
                        @enderror
                        <small class="fs-help">
                            Những món đang giảm giá hoặc đã có lịch Flash Sale
                            sẽ không được chọn lại cho đến khi chương trình kết thúc.
                        </small>
                    </div>
                    <!-- ==================== CỘT CẤU HÌNH GIẢM GIÁ ==================== -->
                    <div>
                        <h3 class="fs-step-title">
                            <span class="fs-step-number">2</span>
                            Thiết lập chương trình
                        </h3>
                        <div class="fs-field">
                            <label class="fs-label">
                                Hình thức giảm giá
                            </label>
                            <div class="fs-discount-types">
                                <label class="fs-type-option">
                                    <input
                                        type="radio"
                                        name="flash_sale_type"
                                        value="1"
                                        @checked((string) old('flash_sale_type', '1') === '1')
                                    >
                                    <span class="fs-type-box">
                                        <i class="fa-solid fa-percent"></i>
                                        Phần trăm
                                    </span>
                                </label>
                                <label class="fs-type-option">
                                    <input
                                        type="radio"
                                        name="flash_sale_type"
                                        value="2"
                                        @checked((string) old('flash_sale_type') === '2')
                                    >
                                    <span class="fs-type-box">
                                        <i class="fa-solid fa-money-bill-wave"></i>
                                        Số tiền (VNĐ)
                                    </span>
                                </label>
                            </div>
                        </div>
                        <div class="fs-field">
                            <label class="fs-label" for="fsDiscountValue">
                                Mức giảm giá
                            </label>
                            <div class="fs-value-wrapper">
                                <input
                                    type="number"
                                    class="fs-input"
                                    name="flash_sale_value"
                                    id="fsDiscountValue"
                                    min="1"
                                    step="1"
                                    value="{{ old('flash_sale_value') }}"
                                    placeholder="Nhập mức giảm"
                                    required
                                >
                                <span
                                    class="fs-value-unit"
                                    id="fsDiscountUnit"
                                >
                                    %
                                </span>
                            </div>
                            <small
                                class="fs-help"
                                id="fsDiscountHelp"
                            >
                                Nhập mức giảm từ 1 đến 100%.
                            </small>
                            @error('flash_sale_value')
                                <small class="fs-field-error">
                                    {{ $message }}
                                </small>
                            @enderror
                        </div>
                        <div class="fs-time-grid">
                            <div class="fs-field">
                                <label
                                    class="fs-label"
                                    for="fsStartTime"
                                >
                                    Thời gian bắt đầu
                                </label>
                                <input
                                    type="datetime-local"
                                    class="fs-input"
                                    name="flash_sale_start_time"
                                    id="fsStartTime"
                                    value="{{ old('flash_sale_start_time', $defaultStartTime) }}"
                                    required
                                >
                                @error('flash_sale_start_time')
                                    <small class="fs-field-error">
                                        {{ $message }}
                                    </small>
                                @enderror
                            </div>
                            <div class="fs-field">
                                <label
                                    class="fs-label"
                                    for="fsEndTime"
                                >
                                    Thời gian kết thúc
                                </label>
                                <input
                                    type="datetime-local"
                                    class="fs-input"
                                    name="flash_sale_end_time"
                                    id="fsEndTime"
                                    value="{{ old('flash_sale_end_time', $defaultEndTime) }}"
                                    required
                                >
                                @error('flash_sale_end_time')
                                    <small class="fs-field-error">
                                        {{ $message }}
                                    </small>
                                @enderror
                            </div>
                        </div>
                        <div class="fs-field">
                            <label class="fs-label">
                                Thời lượng chương trình
                            </label>
                            <input
                                type="text"
                                class="fs-input"
                                id="fsDuration"
                                value="--"
                                readonly
                            >
                        </div>
                        <div class="fs-information">
                            <i class="fa-solid fa-circle-info"></i>
                            <div>
                                Có thể tạo nhiều Flash Sale cùng khung giờ
                                với các mức giảm khác nhau.
                                Mỗi món chỉ được tham gia một lịch giảm giá
                                chưa kết thúc.
                                Thời gian sử dụng múi giờ Việt Nam (GMT+7).
                            </div>
                        </div>
                    </div>
                </div>
                <!-- ==================== XEM TRƯỚC GIÁ ==================== -->
                <div class="fs-preview">
                    <div class="fs-preview-header">
                        <div class="fs-preview-title">
                            <i class="fa-solid fa-calculator"></i>
                            Xem trước giá bán
                        </div>
                        <span
                            class="fs-preview-count"
                            id="fsPreviewCount"
                        >
                            0 món ăn
                        </span>
                    </div>
                    <div class="fs-preview-scroll">
                        <table class="fs-preview-table">
                            <thead>
                                <tr>
                                    <th>Món ăn</th>
                                    <th>Giá gốc</th>
                                    <th>Tiền giảm</th>
                                    <th>Giá Flash Sale</th>
                                </tr>
                            </thead>
                            <tbody id="fsPreviewBody">
                                <tr>
                                    <td
                                        colspan="4"
                                        class="fs-preview-empty"
                                    >
                                        Chọn món ăn để xem trước giá bán.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- ==================== NÚT THAO TÁC ==================== -->
                <div class="fs-form-actions">
                    <span class="fs-action-note">
                        Flash Sale sẽ tự động kích hoạt khi đến thời gian bắt đầu.
                    </span>
                    <div class="fs-button-group">
                        <button
                            type="submit"
                            class="fs-button fs-button-primary"
                            id="fsSubmitButton"
                            disabled
                        >
                            Tạo Flash Sale
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>
    @endif
    <!-- ==================== DANH SÁCH FLASH SALE ==================== -->
    <section class="fs-panel">
        <div class="fs-panel-header">
            <div>
                <h2 class="fs-panel-title">
                    Danh sách Flash Sale
                </h2>
                <p class="fs-panel-description">
                    Theo dõi các món đang giảm giá, sắp diễn ra và đã kết thúc.
                </p>
            </div>
        </div>
        <div class="fs-table-toolbar">
            <div class="fs-filter-tabs">
                <button
                    type="button"
                    class="fs-filter-button is-active"
                    data-filter="all"
                >
                    Tất cả
                </button>
                <button
                    type="button"
                    class="fs-filter-button"
                    data-filter="active"
                >
                    Đang diễn ra
                </button>
                <button
                    type="button"
                    class="fs-filter-button"
                    data-filter="upcoming"
                >
                    Sắp diễn ra
                </button>
                <button
                    type="button"
                    class="fs-filter-button"
                    data-filter="expired"
                >
                    Đã kết thúc
                </button>
            </div>
            <div class="fs-search-wrapper fs-table-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    class="fs-input"
                    id="fsTableSearch"
                    placeholder="Tìm tên, mã món, danh mục..."
                >
            </div>
        </div>
        <div class="fs-table-scroll">
            <table role="table" aria-label="Danh sách Flash Sale" class="admin-table-cards fs-table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th role="columnheader" scope="col">Món ăn</th>
                        <th role="columnheader" scope="col">Giá gốc</th>
                        <th role="columnheader" scope="col">Mức giảm</th>
                        <th role="columnheader" scope="col">Giá hiện tại</th>
                        <th role="columnheader" scope="col">Thời gian áp dụng</th>
                        <th role="columnheader" scope="col">Trạng thái</th>
                    </tr>
                </thead>
                <tbody role="rowgroup" id="fsSaleTableBody">
                    @foreach($flashSales as $flashSale)
                        <tr role="row"
                            class="fs-sale-row"
                            data-id="{{ $flashSale->id_product }}"
                            data-name="{{ $flashSale->name }}"
                            data-category="{{ $flashSale->category_name }}"
                            data-enabled="{{ $flashSale->isFlashSale ? 1 : 0 }}"
                            data-product-active="{{ $flashSale->is_active ? 1 : 0 }}"
                            data-start="{{ $flashSale->flash_sale_start_time?->toIso8601String() }}"
                            data-end="{{ $flashSale->flash_sale_end_time?->toIso8601String() }}"
                            data-price="{{ $flashSale->price }}"
                            data-type="{{ $flashSale->flash_sale_type }}"
                            data-value="{{ $flashSale->flash_sale_value }}"
                            data-status="{{ $flashSale->flashSaleStatus() }}"
                        >
                            <td role="cell" data-label="Món ăn" class="admin-table-wide">
                                <div class="fs-table-product">
                                    <img
                                        src="{{ $flashSale->image }}"
                                        alt="{{ $flashSale->name }}"
                                        class="fs-table-image"
                                        loading="lazy"
                                    >
                                    <div>
                                        <div class="fs-table-product-name">
                                            {{ $flashSale->name }}
                                        </div>
                                        <span class="fs-table-category">
                                            {{ $flashSale->category_name ?? 'Món ăn' }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td role="cell" data-label="Giá gốc">
                                <span class="fs-original-price">
                                    {{ number_format($flashSale->price, 0, ',', '.') }}đ
                                </span>
                            </td>
                            <td role="cell" data-label="Mức giảm">
                                @if($flashSale->flash_sale_type === 1)
                                    <span class="fs-discount-tag">
                                        -{{ $flashSale->flash_sale_value }}%
                                    </span>
                                @elseif($flashSale->flash_sale_type === 2)
                                    <span class="fs-discount-tag fs-discount-tag-fixed">
                                        -{{ number_format($flashSale->flash_sale_value, 0, ',', '.') }}đ
                                    </span>
                                @else
                                    <span>Chưa thiết lập</span>
                                @endif
                            </td>
                            <td role="cell" data-label="Giá hiện tại">
                                <span class="fs-current-price">
                                    {{ number_format($flashSale->currentPrice(), 0, ',', '.') }}đ
                                </span>
                            </td>
                            <td role="cell" data-label="Thời gian áp dụng" class="fs-schedule-cell">
                                <div class="fs-time-text">
                                    <span class="fs-time-label">Từ:</span>
                                    {{ $flashSale->flash_sale_start_time?->format('d/m/Y H:i') ?? '--' }}
                                </div>
                                <div class="fs-time-text">
                                    <span class="fs-time-label">Đến:</span>
                                    {{ $flashSale->flash_sale_end_time?->format('d/m/Y H:i') ?? '--' }}
                                </div>
                            </td>
                            <td role="cell" data-label="Trạng thái">
                                <span class="fs-status fs-status-{{ $flashSale->flashSaleStatus() }}">
                                    {{ $flashSale->flashSaleStatusLabel() }}
                                </span>
                                <small class="fs-countdown"></small>
                            </td>
                        </tr>
                    @endforeach
                    <tr role="row" id="fsTableEmpty" hidden>
                        <td role="cell"
                            colspan="6"
                            class="fs-preview-empty"
                        >
                            Không có Flash Sale phù hợp.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="fs-table-footer" id="fsTableFooter">
            Hiển thị {{ $flashSales->count() }} món Flash Sale
        </div>
    </section>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // ==================== KHAI BÁO ====================
        const form = document.getElementById('fsCreateForm');
        const productSearch =
            document.getElementById('fsProductSearch');
        const categoryFilter =
            document.getElementById('fsCategoryFilter');
        const selectAll =
            document.getElementById('fsSelectAll');
        const selectedCount =
            document.getElementById('fsSelectedCount');
        const productOptions = Array.from(
            document.querySelectorAll('.fs-product-option')
        );
        const productChecks = Array.from(
            document.querySelectorAll('.fs-product-check')
        );
        const discountTypes = Array.from(
            document.querySelectorAll(
                'input[name="flash_sale_type"]'
            )
        );
        const discountValue =
            document.getElementById('fsDiscountValue');
        const discountUnit =
            document.getElementById('fsDiscountUnit');
        const discountHelp =
            document.getElementById('fsDiscountHelp');
        const startTime =
            document.getElementById('fsStartTime');
        const endTime =
            document.getElementById('fsEndTime');
        const duration =
            document.getElementById('fsDuration');
        const previewBody =
            document.getElementById('fsPreviewBody');
        const previewCount =
            document.getElementById('fsPreviewCount');
        const submitButton =
            document.getElementById('fsSubmitButton');
        const resetButton =
            document.getElementById('fsResetButton');
        const tableSearch =
            document.getElementById('fsTableSearch');
        const filterButtons = Array.from(
            document.querySelectorAll('.fs-filter-button')
        );
        const saleRows = Array.from(
            document.querySelectorAll('.fs-sale-row')
        );
        let currentFilter = 'all';
        let submitting = false;
        const page = document.getElementById('fsPage');
        const defaultStartTime = page.dataset.defaultStart;
        const defaultEndTime = page.dataset.defaultEnd;
        // ==================== ĐỒNG BỘ GIỜ SERVER ====================
        const initialServerTime = Number(page.dataset.serverTime);
        const initialClientTime = performance.now();
        function getCurrentTime() {
            return initialServerTime
                + (performance.now() - initialClientTime);
        }
        function updateClock() {
            document.getElementById('fsCurrentTime').textContent =
                new Intl.DateTimeFormat('vi-VN', {
                    timeZone: 'Asia/Ho_Chi_Minh',
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).format(new Date(getCurrentTime()));
        }
        // ==================== HÀM HỖ TRỢ ====================
        function formatMoney(value) {
            return new Intl.NumberFormat('vi-VN')
                .format(Math.round(value)) + 'đ';
        }
        function normalizeText(value, ignoreAccents = false) {
            const text = String(value ?? '')
                .normalize('NFC')
                .toLocaleLowerCase('vi-VN')
                .trim()
                .replace(/\s+/g, ' ');
            return ignoreAccents
                ? text.normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd')
                : text;
        }
        function matchesKeyword(keyword, ...fields) {
            const exact = normalizeText(keyword);
            const folded = normalizeText(keyword, true);
            const ignoreAccents = exact === folded;
            const needle = ignoreAccents ? folded : exact;
            return !needle || fields.some(field =>
                normalizeText(field, ignoreAccents).includes(needle)
            );
        }
        function matchesProduct(keyword, name, category, id) {
            const code = normalizeText(keyword);
            const numeric = code.match(/^(?:#?(?:sp|ma|mã)\s*)?([0-9]+)$/u);
            if (numeric) {
                return Number(numeric[1]) === Number(id)
                    || matchesKeyword(keyword, name, category);
            }
            return matchesKeyword(keyword, name, category);
        }
        function getDiscountType() {
            return document.querySelector(
                'input[name="flash_sale_type"]:checked'
            )?.value || '1';
        }
        function getSelectedProducts() {
            return productChecks.filter(function (checkbox) {
                return checkbox.checked && !checkbox.disabled;
            });
        }
        function getVisibleSelectableProducts() {
            return productChecks.filter(function (checkbox) {
                return !checkbox.disabled
                    && !checkbox.closest('.fs-product-option').hidden;
            });
        }
        function parseVietnamDate(value) {
            if (!value) return NaN;
            return Date.parse(value + ':00+07:00');
        }
        // ==================== TÌM KIẾM MÓN ĂN ====================
        function filterProducts() {
            if (!productSearch || !categoryFilter) {
                return;
            }
            const keyword = productSearch.value;
            const category = categoryFilter.value;
            let visibleCount = 0;
            productOptions.forEach(function (option) {
                const name = option.dataset.name;
                const categoryName = option.dataset.category || '';
                const matchesSearch =
                    matchesProduct(keyword, name, categoryName, option.dataset.productId);
                const matchCategory =
                    !category || categoryName === category;
                const visible = matchesSearch && matchCategory;
                option.hidden = !visible;
                if (visible) {
                    visibleCount++;
                }
            });
            document.getElementById('fsProductEmpty').hidden =
                visibleCount > 0 || productOptions.length === 0;
            updateSelectAll();
        }
        productSearch?.addEventListener('input', filterProducts);
        categoryFilter?.addEventListener('change', filterProducts);
        // ==================== CHỌN TẤT CẢ ====================
        function updateSelectAll() {
            if (!selectAll) {
                return;
            }
            const visibleChecks = getVisibleSelectableProducts();
            const checkedCount = visibleChecks.filter(function (checkbox) {
                return checkbox.checked;
            }).length;
            selectAll.disabled = visibleChecks.length === 0;
            selectAll.checked =
                visibleChecks.length > 0
                && checkedCount === visibleChecks.length;
            selectAll.indeterminate =
                checkedCount > 0
                && checkedCount < visibleChecks.length;
        }
        selectAll?.addEventListener('change', function () {
            getVisibleSelectableProducts().forEach(function (checkbox) {
                checkbox.checked = selectAll.checked;
            });
            updateSelection();
        });
        productChecks.forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                updateSelection();
            });
        });
        // ==================== CẬP NHẬT MÓN ĐÃ CHỌN ====================
        function updateSelection() {
            if (!selectedCount || !previewCount) {
                return;
            }
            const selected = getSelectedProducts();
            selectedCount.textContent =
                selected.length + ' món đã chọn';
            previewCount.textContent =
                selected.length + ' món ăn';
            productChecks.forEach(function (checkbox) {
                checkbox.closest('.fs-product-option')
                    .classList.toggle(
                        'is-selected',
                        checkbox.checked && !checkbox.disabled
                    );
            });
            updateSelectAll();
            updateDiscountSettings();
            updatePreview();
        }
        // ==================== THIẾT LẬP GIẢM GIÁ ====================
        function updateDiscountSettings() {
            if (!discountUnit || !discountValue || !discountHelp) {
                return;
            }
            const type = getDiscountType();
            const selected = getSelectedProducts();
            if (type === '1') {
                discountUnit.textContent = '%';
                discountValue.max = '100';
                discountHelp.textContent =
                    'Nhập mức giảm từ 1 đến 100%.';
            } else {
                discountUnit.textContent = 'VNĐ';
                if (selected.length > 0) {
                    const minPrice = Math.min(
                        ...selected.map(function (checkbox) {
                            return Number(checkbox.dataset.price);
                        })
                    );
                    discountValue.max = String(minPrice);
                    discountHelp.textContent =
                        'Mức giảm tối đa: ' + formatMoney(minPrice)
                        + ' (giá món thấp nhất được chọn).';
                } else {
                    discountValue.removeAttribute('max');
                    discountHelp.textContent =
                        'Mức giảm không được lớn hơn giá món ăn.';
                }
            }
        }
        discountTypes.forEach(function (radio) {
            radio.addEventListener('change', function () {
                discountValue.value = '';
                updateDiscountSettings();
                updatePreview();
            });
        });
        discountValue?.addEventListener('input', updatePreview);
        // ==================== TÍNH GIÁ ====================
        function calculateDiscount(price, type, value) {
            if (type === '1') {
                return Math.round(price * value / 100);
            }
            return value;
        }
        // ==================== KIỂM TRA THỜI GIAN ====================
        function validateTime() {
            if (!startTime || !endTime || !duration) {
                return true;
            }
            const start = parseVietnamDate(startTime.value);
            const end = parseVietnamDate(endTime.value);
            const currentMinute =
                Math.floor(getCurrentTime() / 60000) * 60000;
            startTime.setCustomValidity('');
            endTime.setCustomValidity('');
            if (startTime.value) {
                endTime.min = startTime.value;
            } else {
                endTime.removeAttribute('min');
            }
            if (!Number.isFinite(start) || !Number.isFinite(end)) {
                duration.value = '--';
                return false;
            }
            if (start < currentMinute) {
                startTime.setCustomValidity(
                    'Thời gian bắt đầu không được ở trong quá khứ.'
                );
                duration.value = 'Thời gian không hợp lệ';
                return false;
            }
            if (end <= start || end <= getCurrentTime()) {
                endTime.setCustomValidity(
                    'Thời gian kết thúc phải sau thời gian bắt đầu và thời gian hiện tại.'
                );
                duration.value = 'Thời gian không hợp lệ';
                return false;
            }
            const totalMinutes =
                Math.floor((end - start) / 60000);
            const days = Math.floor(totalMinutes / 1440);
            const hours =
                Math.floor((totalMinutes % 1440) / 60);
            const minutes = totalMinutes % 60;
            const parts = [];
            if (days > 0) {
                parts.push(days + ' ngày');
            }
            if (hours > 0) {
                parts.push(hours + ' giờ');
            }
            if (minutes > 0) {
                parts.push(minutes + ' phút');
            }
            duration.value = parts.join(' ') || '0 phút';
            return true;
        }
        startTime?.addEventListener('change', updatePreview);
        endTime?.addEventListener('change', updatePreview);
        // ==================== XEM TRƯỚC GIÁ ====================
        function createCell(text, className = '') {
            const td = document.createElement('td');
            td.textContent = text;
            if (className) {
                td.className = className;
            }
            return td;
        }
        function updatePreview() {
            if (!previewBody || !submitButton) {
                return;
            }
            const selected = getSelectedProducts();
            const type = getDiscountType();
            const value = Number(discountValue.value);
            const validTime = validateTime();
            let validDiscount =
                Number.isInteger(value) && value > 0;
            discountValue.setCustomValidity('');
            if (type === '1' && value > 100) {
                validDiscount = false;
                discountValue.setCustomValidity(
                    'Mức giảm không được vượt quá 100%.'
                );
            }
            previewBody.replaceChildren();
            if (selected.length === 0) {
                const row = document.createElement('tr');
                const cell = createCell(
                    'Chọn món ăn để xem trước giá bán.',
                    'fs-preview-empty'
                );
                cell.colSpan = 4;
                row.appendChild(cell);
                previewBody.appendChild(row);
            } else {
                selected.forEach(function (checkbox) {
                    const name = checkbox.dataset.name;
                    const price =
                        Number(checkbox.dataset.price);
                    const row = document.createElement('tr');
                    row.appendChild(createCell(name));
                    row.appendChild(
                        createCell(formatMoney(price))
                    );
                    const isInvalid =
                        !Number.isInteger(value)
                        || value <= 0
                        || (type === '1' && value > 100)
                        || (type === '2' && value > price);
                    if (isInvalid) {
                        validDiscount = false;
                        row.appendChild(createCell('--'));
                        row.appendChild(
                            createCell(
                                'Mức giảm chưa hợp lệ',
                                'fs-preview-invalid'
                            )
                        );
                        if (type === '2' && value > price) {
                            discountValue.setCustomValidity(
                                'Mức giảm vượt quá giá của món ' + name
                            );
                        }
                    } else {
                        const discount = calculateDiscount(
                            price,
                            type,
                            value
                        );
                        const finalPrice =
                            Math.max(0, price - discount);
                        row.appendChild(
                            createCell(
                                '-' + formatMoney(discount)
                            )
                        );
                        row.appendChild(
                            createCell(
                                formatMoney(finalPrice),
                                'fs-preview-sale-price'
                            )
                        );
                    }
                    previewBody.appendChild(row);
                });
            }
            submitButton.disabled =
                submitting
                || selected.length === 0
                || !validDiscount
                || !validTime;
            submitButton.innerHTML =
                '<i class="fa-solid fa-bolt"></i> Tạo Flash Sale'
                + (selected.length > 0
                    ? ' (' + selected.length + ' món)'
                    : '');
        }
        // ==================== LÀM MỚI FORM ====================
        resetButton?.addEventListener('click', function () {
            form.reset();
            productChecks.forEach(function (checkbox) {
                checkbox.checked = false;
            });
            productSearch.value = '';
            categoryFilter.value = '';
            discountValue.value = '';
            discountTypes.forEach(function (radio) {
                radio.checked = radio.value === '1';
            });
            startTime.value = defaultStartTime;
            endTime.value = defaultEndTime;
            filterProducts();
            updateSelection();
        });
        // ==================== KIỂM TRA TRƯỚC KHI GỬI FORM ====================
        form?.addEventListener('submit', function (event) {
            updatePreview();
            if (
                submitting
                || submitButton.disabled
                || !form.checkValidity()
            ) {
                event.preventDefault();
                form.reportValidity();
                return;
            }
            submitting = true;
            submitButton.disabled = true;
            submitButton.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Đang tạo...';
        });
        // ==================== ĐỒNG HỒ ĐẾM NGƯỢC ====================
        function formatCountdown(milliseconds) {
            const totalSeconds =
                Math.max(0, Math.ceil(milliseconds / 1000));
            const days =
                Math.floor(totalSeconds / 86400);
            const hours =
                Math.floor((totalSeconds % 86400) / 3600);
            const minutes =
                Math.floor((totalSeconds % 3600) / 60);
            const seconds =
                totalSeconds % 60;
            const time = [
                String(hours).padStart(2, '0'),
                String(minutes).padStart(2, '0'),
                String(seconds).padStart(2, '0')
            ].join(':');
            return days > 0
                ? days + ' ngày ' + time
                : time;
        }
        // ==================== TỰ ĐỘNG CẬP NHẬT TRẠNG THÁI ====================
        function updateSaleStatuses() {
            const now = getCurrentTime();
            let activeCount = 0;
            let upcomingCount = 0;
            let expiredCount = 0;
            let selectionChanged = false;
            saleRows.forEach(function (row) {
                const start = Date.parse(row.dataset.start);
                const end = Date.parse(row.dataset.end);
                const enabled =
                    row.dataset.enabled === '1';
                const productActive =
                    row.dataset.productActive === '1';
                const price =
                    Number(row.dataset.price);
                const type =
                    row.dataset.type;
                const value =
                    Number(row.dataset.value);
                let status = 'inactive';
                let statusLabel = 'Không hoạt động';
                let countdownText = '';
                let currentPrice = price;
                if (
                    !Number.isFinite(start)
                    || !Number.isFinite(end)
                ) {
                    status = 'inactive';
                } else if (end <= start) {
                    status = 'invalid';
                    statusLabel = 'Không hợp lệ';
                } else if (now >= end) {
                    status = 'expired';
                    statusLabel = 'Đã kết thúc';
                    expiredCount++;
                } else if (!enabled || !productActive) {
                    status = 'inactive';
                } else if (
                    !['1', '2'].includes(type)
                    || value <= 0
                    || (type === '1' && value > 100)
                    || (type === '2' && value > price)
                ) {
                    status = 'invalid';
                    statusLabel = 'Không hợp lệ';
                } else if (now < start) {
                    status = 'upcoming';
                    statusLabel = 'Sắp diễn ra';
                    countdownText =
                        'Bắt đầu sau: '
                        + formatCountdown(start - now);
                    upcomingCount++;
                } else {
                    status = 'active';
                    statusLabel = 'Đang diễn ra';
                    countdownText =
                        'Kết thúc sau: '
                        + formatCountdown(end - now);
                    currentPrice = Math.max(
                        0,
                        price - calculateDiscount(price, type, value)
                    );
                    activeCount++;
                }
                row.dataset.status = status;
                const statusElement =
                    row.querySelector('.fs-status');
                statusElement.className =
                    'fs-status fs-status-' + status;
                statusElement.textContent =
                    statusLabel;
                row.querySelector('.fs-countdown').textContent =
                    countdownText;
                row.querySelector('.fs-current-price').textContent =
                    formatMoney(currentPrice);
                // Kiểm tra khóa món ăn trong danh sách chọn
                const option = productOptions.find(function (item) {
                    return item.dataset.productId === row.dataset.id;
                });
                if (option) {
                    const checkbox =
                        option.querySelector('.fs-product-check');
                    const locked =
                        enabled
                        && Number.isFinite(end)
                        && end > now;
                    if (checkbox.disabled !== locked) {
                        checkbox.disabled = locked;
                        if (locked) {
                            checkbox.checked = false;
                        }
                        option.classList.toggle('is-locked', locked);
                        const oldLabel =
                            option.querySelector('.fs-locked-label');
                        if (!locked && oldLabel) {
                            oldLabel.remove();
                        } else if (locked && !oldLabel) {
                            const label =
                                document.createElement('span');
                            label.className = 'fs-locked-label';
                            label.textContent =
                                'Đã có lịch Flash Sale';
                            option.querySelector('.fs-product-info')
                                .appendChild(label);
                        }
                        selectionChanged = true;
                    }
                }
            });
            const fsTotalCount = document.getElementById('fsTotalCount');
            if (fsTotalCount) fsTotalCount.textContent = saleRows.length;
            const fsActiveCount = document.getElementById('fsActiveCount');
            if (fsActiveCount) fsActiveCount.textContent = activeCount;
            const fsUpcomingCount = document.getElementById('fsUpcomingCount');
            if (fsUpcomingCount) fsUpcomingCount.textContent = upcomingCount;
            const fsExpiredCount = document.getElementById('fsExpiredCount');
            if (fsExpiredCount) fsExpiredCount.textContent = expiredCount;
            if (selectionChanged) {
                updateSelection();
            }
            filterSaleTable();
        }
        // ==================== LỌC DANH SÁCH FLASH SALE ====================
        function filterSaleTable() {
            const keyword = tableSearch?.value ?? '';
            let visibleCount = 0;
            saleRows.forEach(function (row) {
                const name = row.dataset.name;
                const category =
                    row.dataset.category;
                const matchSearch =
                    matchesProduct(keyword, name, category, row.dataset.id);
                const matchStatus =
                    currentFilter === 'all'
                    || row.dataset.status === currentFilter;
                const visible = matchSearch && matchStatus;
                row.hidden = !visible;
                if (visible) {
                    visibleCount++;
                }
            });
            document.getElementById('fsTableEmpty').hidden =
                visibleCount > 0;
            document.getElementById('fsTableFooter').textContent =
                'Hiển thị '
                + visibleCount
                + ' / '
                + saleRows.length
                + ' món Flash Sale';
        }
        filterButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                currentFilter = button.dataset.filter;
                filterButtons.forEach(function (item) {
                    item.classList.toggle(
                        'is-active',
                        item === button
                    );
                });
                filterSaleTable();
            });
        });
        tableSearch?.addEventListener('input', filterSaleTable);
        // ==================== KHỞI TẠO ====================
        if (form) {
            filterProducts();
            updateSelection();
        }
        updateClock();
        updateSaleStatuses();
        // Cập nhật trạng thái, giá và đồng hồ mỗi giây
        window.setInterval(function () {
            updateClock();
            updateSaleStatuses();
            if (form && submitButton && !submitting && !validateTime()) {
                submitButton.disabled = true;
            }
        }, 1000);
        // Cập nhật khi quay lại tab quản trị
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                updateClock();
                updateSaleStatuses();
                if (!submitting) {
                    updatePreview();
                }
            }
        });
    });
</script>
@endsection
