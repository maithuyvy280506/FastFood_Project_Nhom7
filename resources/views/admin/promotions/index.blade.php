@extends('layouts.app')

@section('content')
@php
    $title = 'Quản lý khuyến mãi';
    $isAdmin = (int) session('user_role', 0) === 1;
@endphp

<style>
    /* CẤU HÌNH CHUNG */
    .vc-page {
        --vc-primary: #d65c43;
        --vc-text: #293548;
        --vc-muted: #8490a3;
        --vc-border: #e7eaf0;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
        color: var(--vc-text);
    }
    .vc-page *, .vc-page *::before, .vc-page *::after {
        box-sizing: border-box;
    }
    .vc-page input, .vc-page select, .vc-page button {
        font-family: inherit;
    }
    .vc-page [hidden] {
        display: none !important;
    }

    /* TIÊU ĐỀ */
    .vc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 22px 24px;
        margin-bottom: 22px;
        background: #fff;
        border: 1px solid var(--vc-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
    }
    .vc-header h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: var(--vc-text);
        line-height: 1.4;
    }
    .vc-add-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 43px;
        padding: 10px 18px;
        background: linear-gradient(100deg,#d65c43,#ed954c);
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: .2s;
    }
    .vc-add-button:hover {
        color: #fff;
        text-decoration: none;
        filter: brightness(.95);
    }

    /* THÔNG BÁO */
    .vc-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        margin-bottom: 18px;
        border-radius: 8px;
        font-size: 13px;
    }
    .vc-alert-success {
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }
    .vc-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    /* KHỐI DANH SÁCH */
    .vc-panel {
        width: 100%;
        min-width: 0;
        max-width: 100%;
        background: #fff;
        border: 1px solid var(--vc-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
        overflow: hidden;
    }
    .vc-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 20px 24px;
        border-bottom: 1px solid var(--vc-border);
    }
    .vc-panel-heading h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: var(--vc-text);
    }
    .vc-total-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        background: #fff1e9;
        color: var(--vc-primary);
        border-radius: 7px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* BỘ LỌC */
    .vc-filter-form {
        display: grid;
        grid-template-columns: minmax(180px,1.5fr) minmax(150px,1fr) auto;
        align-items: end;
        gap: 15px;
        padding: 20px 24px;
        margin: 0;
        border-bottom: 1px solid var(--vc-border);
    }
    .vc-field {
        min-width: 0;
    }
    .vc-label {
        display: block;
        margin-bottom: 7px;
        color: #465367;
        font-size: 13px;
        font-weight: 600;
    }
    .vc-input {
        display: block;
        width: 100%;
        min-width: 0;
        height: 43px;
        padding: 10px 13px;
        background: #fff;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        font-size: 13px;
        color: var(--vc-text);
        outline: none;
        transition: .2s;
    }
    .vc-input:focus {
        border-color: var(--vc-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.1);
    }
    .vc-input::placeholder {
        color: #94a3b8;
    }
    .vc-search-wrap {
        position: relative;
    }
    .vc-search-wrap i {
        position: absolute;
        left: 13px;
        top: 15px;
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    .vc-search-wrap input {
        padding-left: 36px;
    }
    .vc-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .vc-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 43px;
        padding: 10px 16px;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: .2s;
    }
    .vc-button-primary {
        background: var(--vc-primary);
        color: #fff;
        border-color: var(--vc-primary);
    }
    .vc-button-primary:hover {
        background: #bd4933;
        color: #fff;
    }
    .vc-button-secondary {
        background: #fff;
        border-color: #dce1e9;
        color: #64748b;
    }
    .vc-button-secondary:hover {
        background: #f1f5f9;
        color: var(--vc-text);
        text-decoration: none;
    }

    /* BẢNG KHUYẾN MÃI */
    .vc-table-scroll {
        display: block;
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        scrollbar-width: thin;
    }
    .vc-table {
        width: 100%;
        min-width: 990px;
        border-collapse: collapse;
        font-size: 13px;
    }
    .vc-table thead {
        background: #f8fafc;
    }
    .vc-table th {
        padding: 15px 13px;
        border-bottom: 1px solid var(--vc-border);
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        text-align: left;
        white-space: nowrap;
    }
    .vc-table td {
        padding: 17px 13px;
        border-bottom: 1px solid #eef0f4;
        color: var(--vc-text);
        vertical-align: middle;
    }
    .vc-table tbody tr:hover {
        background: #fffaf7;
    }
    .vc-table tbody tr:last-child td {
        border-bottom: none;
    }
    .vc-center {
        text-align: center !important;
    }

    /* MÃ KHUYẾN MÃI */
    .vc-code {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 10px;
        color: var(--vc-primary);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        letter-spacing: .3px;
    }
    .vc-name {
        display: block;
        min-width: 130px;
        max-width: 210px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    /* LOẠI VÀ GIÁ TRỊ KHUYẾN MÃI */
    .vc-discount {
        display: block;
        font-size: 14px;
        font-weight: 700;
        color: var(--vc-primary);
        white-space: nowrap;
    }
    .vc-type {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 5px;
        padding: 3px 7px;
        border-radius: 5px;
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
    }
    .vc-type-percent {
        background: #f3e8ff;
        color: #7c3aed;
    }
    .vc-type-fixed {
        background: #edf4ff;
        color: #2563eb;
    }
    .vc-type-shipping {
        background: #e9f9ef;
        color: #15803d;
    }
    .vc-min-price {
        color: #465367;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* SỐ LƯỢNG VÀ TIẾN TRÌNH */
    .vc-usage {
        min-width: 95px;
        max-width: 135px;
    }
    .vc-usage-text {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 7px;
        font-size: 12px;
        white-space: nowrap;
    }
    .vc-usage-text strong {
        color: var(--vc-text);
        font-weight: 700;
    }
    .vc-usage-percent {
        color: var(--vc-muted);
        font-size: 10px;
    }
    .vc-progress {
        width: 100%;
        height: 6px;
        border-radius: 20px;
        background: #edf0f4;
        overflow: hidden;
    }
    .vc-progress-bar {
        display: block;
        width: 0%;
        max-width: 100%;
        height: 100%;
        border-radius: 20px;
        background: linear-gradient(90deg,#d65c43,#ed954c);
        transition: width .3s;
    }
    .vc-progress-bar.is-full {
        background: #dc2626;
    }
    .vc-usage-note {
        display: block;
        margin-top: 5px;
        font-size: 10px;
        color: #94a3b8;
    }

    /* THỜI HẠN */
    .vc-date {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: #465367;
        white-space: nowrap;
    }
    .vc-date i {
        color: #94a3b8;
        font-size: 11px;
    }
    .vc-end-date {
        margin-top: 4px;
        color: #8490a3;
        font-size: 11px;
        white-space: nowrap;
    }

    /* TRẠNG THÁI */
    .vc-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }
    .vc-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }
    .vc-status-active {
        background: #e9f9ef;
        color: #15803d;
    }
    .vc-status-upcoming {
        background: #fff4dc;
        color: #b45309;
    }
    .vc-status-expired {
        background: #f1f5f9;
        color: #64748b;
    }
    .vc-status-unknown {
        background: #feecec;
        color: #dc2626;
    }

    /* THAO TÁC */
    .vc-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .vc-action-form {
        margin: 0;
    }
    .vc-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        padding: 0;
        border: 1px solid transparent;
        border-radius: 7px;
        font-size: 13px;
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }
    .vc-action-edit {
        background: #edf4ff;
        border-color: #dbeafe;
        color: #2563eb;
    }
    .vc-action-edit:hover {
        background: #2563eb;
        color: #fff;
        text-decoration: none;
    }
    .vc-action-delete {
        background: #fff5f5;
        border-color: #fecaca;
        color: #dc2626;
    }
    .vc-action-delete:hover {
        background: #dc2626;
        color: #fff;
    }
    .vc-action-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* CỐ ĐỊNH CỘT THAO TÁC */
    .vc-table th:last-child,
    .vc-table td:last-child:not([colspan]) {
        position: sticky;
        right: 0;
        background: #fff;
        box-shadow: -3px 0 8px rgba(0,0,0,.035);
    }
    .vc-table th:last-child {
        z-index: 3;
        background: #f8fafc;
    }
    .vc-table td:last-child:not([colspan]) {
        z-index: 2;
    }
    .vc-table tbody tr:hover td:last-child:not([colspan]) {
        background: #fffaf7;
    }

    /* DANH SÁCH TRỐNG */
    .vc-empty {
        padding: 55px 20px !important;
        text-align: center;
    }
    .vc-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 65px;
        height: 65px;
        margin: 0 auto 15px;
        background: #fff1e9;
        color: var(--vc-primary);
        border-radius: 50%;
        font-size: 26px;
    }
    .vc-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        font-weight: 600;
    }
    .vc-empty p {
        margin: 0;
        font-size: 13px;
        color: var(--vc-muted);
    }
    .vc-empty-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 20px;
    }

    /* PHÂN TRANG */
    .vc-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 19px 24px;
        border-top: 1px solid var(--vc-border);
        background: #fff;
    }
    .vc-pagination-info {
        color: var(--vc-muted);
        font-size: 12px;
    }
    .vc-pagination-info strong {
        color: var(--vc-text);
        font-weight: 600;
    }
    .vc-pagination .admin-pagination {
        padding: 0;
        margin: 0;
        border: none;
    }
    .vc-pagination .pagination {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 0;
        margin: 0;
        list-style: none;
    }
    .vc-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 33px;
        height: 33px;
        padding: 5px 10px;
        background: #fff;
        border: 1px solid var(--vc-border);
        border-radius: 7px;
        color: #64748b;
        font-size: 12px;
        text-decoration: none;
    }
    .vc-pagination .page-item.active .page-link {
        background: var(--vc-primary);
        border-color: var(--vc-primary);
        color: #fff;
    }

    /* POPUP XÁC NHẬN XÓA */
    .vc-modal {
        position: fixed;
        inset: 0;
        width: min(440px,calc(100% - 30px));
        max-height: calc(100vh - 40px);
        margin: auto;
        padding: 30px 27px 25px;
        background: #fff;
        border: 1px solid var(--vc-border);
        border-radius: 16px;
        box-shadow: 0 20px 60px rgba(15,23,42,.2);
        text-align: center;
        color: var(--vc-text);
        overflow-y: auto;
    }
    .vc-modal::backdrop {
        background: rgba(15,23,42,.52);
        backdrop-filter: blur(3px);
    }
    .vc-modal[open] {
        animation: vcModalShow .2s ease-out;
    }
    @keyframes vcModalShow {
        from {
            opacity: 0;
            transform: translateY(10px) scale(.96);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    .vc-modal-close {
        position: absolute;
        top: 13px;
        right: 13px;
        width: 30px;
        height: 30px;
        border: none;
        border-radius: 7px;
        background: transparent;
        color: #94a3b8;
        font-size: 16px;
        cursor: pointer;
    }
    .vc-modal-close:hover {
        background: #f1f5f9;
        color: #475569;
    }
    .vc-modal-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        height: 70px;
        margin: 0 auto 18px;
        background: #feecec;
        color: #dc2626;
        border-radius: 50%;
        font-size: 27px;
    }
    .vc-modal-title {
        margin: 0 0 10px;
        font-size: 21px;
        font-weight: 700;
        line-height: 1.4;
    }
    .vc-modal-description {
        margin: 0 0 18px;
        font-size: 13px;
        color: #64748b;
        line-height: 1.7;
    }

    /* THÔNG TIN VOUCHER TRONG POPUP */
    .vc-modal-voucher {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px;
        margin-bottom: 17px;
        background: #fffaf7;
        border: 1px dashed #efb59e;
        border-radius: 10px;
        text-align: left;
    }
    .vc-modal-ticket {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 55px;
        height: 55px;
        flex-shrink: 0;
        background: #fff1e9;
        color: var(--vc-primary);
        border-radius: 9px;
        font-size: 23px;
    }
    .vc-modal-voucher-info {
        flex: 1;
        min-width: 0;
    }
    .vc-modal-code {
        display: block;
        color: var(--vc-primary);
        font-size: 16px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .vc-modal-name {
        display: block;
        margin-top: 4px;
        color: var(--vc-text);
        font-size: 13px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }
    .vc-modal-value {
        display: block;
        margin-top: 4px;
        color: #64748b;
        font-size: 12px;
    }
    .vc-modal-warning {
        padding: 13px;
        margin-bottom: 22px;
        background: #fff5f5;
        border-radius: 8px;
        color: #b91c1c;
        font-size: 12px;
        line-height: 1.7;
    }
    .vc-modal-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 11px;
    }
    .vc-modal-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 43px;
        padding: 10px 15px;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
    }
    .vc-modal-cancel {
        background: #fff;
        border-color: #dce1e9;
        color: #64748b;
    }
    .vc-modal-cancel:hover {
        background: #f1f5f9;
    }
    .vc-modal-confirm {
        background: #dc2626;
        border-color: #dc2626;
        color: #fff;
    }
    .vc-modal-confirm:hover:not(:disabled) {
        background: #b91c1c;
        border-color: #b91c1c;
    }
    .vc-modal-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* RESPONSIVE */
    @media (max-width: 1200px) {
        .vc-table th, .vc-table td {
            padding: 13px 10px;
        }
        .vc-table {
            min-width: 960px;
        }
    }
    @media (max-width: 768px) {
        .vc-header, .vc-panel-heading {
            padding: 17px;
        }
        .vc-header h1 {
            font-size: 19px;
        }
        .vc-filter-form {
            grid-template-columns: repeat(2,minmax(0,1fr));
            padding: 17px;
            gap: 12px;
        }
        .vc-filter-actions {
            grid-column: 1 / -1;
            justify-content: flex-end;
        }
        .vc-pagination {
            padding: 16px;
        }
    }
    @media (max-width: 480px) {
        .vc-header h1 {
            font-size: 18px;
        }
        .vc-add-button {
            width: 100%;
        }
        .vc-filter-form {
            grid-template-columns: 1fr;
        }
        .vc-filter-actions .vc-button {
            flex: 1;
        }
        .vc-pagination {
            justify-content: center;
        }
        .vc-pagination-info {
            width: 100%;
            text-align: center;
        }
        .vc-modal {
            padding: 25px 20px;
        }
        .vc-modal-title {
            font-size: 19px;
        }
    }
</style>

<div class="admin-page vc-page">
    <!-- TIÊU ĐỀ -->
    <div class="vc-header">
        <h1>QUẢN LÝ KHUYẾN MÃI</h1>
        @if ($isAdmin)
            <a href="{{ route('admin.promotions.create') }}" class="vc-add-button">
                <i class="fa-solid fa-plus"></i> Thêm mã khuyến mãi
            </a>
        @endif
    </div>

    <!-- THÔNG BÁO -->
    @if(session('success'))
        <div class="vc-alert vc-alert-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="vc-alert vc-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="vc-alert vc-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <!-- DANH SÁCH KHUYẾN MÃI -->
    <section class="vc-panel">
        <div class="vc-panel-heading">
            <h2>Danh sách mã khuyến mãi</h2>
            <span class="vc-total-count">
                {{ $promotions->total() }} mã khuyến mãi
            </span>
        </div>

        <!-- BỘ LỌC -->
        <form action="{{ route('admin.promotions.index') }}" method="GET" class="vc-filter-form">
            <div class="vc-field">
                <label class="vc-label" for="vcSearch">Tìm mã / tên khuyến mãi</label>
                <div class="vc-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="search" id="vcSearch" class="vc-input"
                           value="{{ request('search') }}" placeholder="Nhập mã hoặc tên khuyến mãi...">
                </div>
            </div>
            <div class="vc-field">
                <label class="vc-label" for="vcStatus">Trạng thái</label>
                <select name="status" id="vcStatus" class="vc-input">
                    <option value="">Tất cả trạng thái</option>
                    <option value="active" @selected(request('status') === 'active')>
                        Đang diễn ra
                    </option>
                    <option value="upcoming" @selected(request('status') === 'upcoming')>
                        Sắp diễn ra
                    </option>
                    <option value="expired" @selected(request('status') === 'expired')>
                        Đã kết thúc
                    </option>
                </select>
            </div>
            <div class="vc-filter-actions">
                <button type="submit" class="vc-button vc-button-primary">
                    <i class="fa-solid fa-filter"></i> Lọc
                </button>
                <a href="{{ route('admin.promotions.index') }}" class="vc-button vc-button-secondary">
                    <i class="fa-solid fa-rotate-left"></i> Xóa lọc
                </a>
            </div>
        </form>

        <!-- BẢNG KHUYẾN MÃI -->
        <div class="vc-table-scroll">
            <table class="vc-table">
                <thead>
                    <tr>
                        <th>Mã khuyến mãi</th>
                        <th>Tên khuyến mãi</th>
                        <th>Loại / Giá trị</th>
                        <th>Đơn tối thiểu</th>
                        <th>Đã sử dụng</th>
                        <th>Thời hạn</th>
                        <th>Trạng thái</th>
                        @if ($isAdmin)
                            <th class="vc-center">Thao tác</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($promotions as $promotion)
                        @php
                            $statusLabel = strtolower(trim((string) $promotion->statusLabel()));
                            $statusText = match($statusLabel) {
                                'active' => 'Đang diễn ra',
                                'upcoming' => 'Sắp diễn ra',
                                'expired' => 'Đã kết thúc',
                                default => 'Không xác định',
                            };
                            $statusClass = match($statusLabel) {
                                'active' => 'vc-status-active',
                                'upcoming' => 'vc-status-upcoming',
                                'expired' => 'vc-status-expired',
                                default => 'vc-status-unknown',
                            };

                            $type = (int) $promotion->type;
                            $typeLabel = match($type) {
                                1 => 'Phần trăm',
                                2 => 'VND',
                                default => 'Vận chuyển',
                            };
                            $typeClass = match($type) {
                                1 => 'vc-type-percent',
                                2 => 'vc-type-fixed',
                                default => 'vc-type-shipping',
                            };
                            $typeIcon = match($type) {
                                1 => '',
                                2 => '',
                                default => '',
                            };

                            $discountText = $type === 1
                                ? 'Giảm '.$promotion->value.'%'
                                : 'Giảm '.number_format($promotion->value, 0, ',', '.').'đ';

                            $used = max(0, (int) $promotion->used);
                            $quantity = max(0, (int) $promotion->quantity);
                            $remaining = max(0, $quantity - $used);
                            $usagePercent = $quantity > 0
                                ? min(100, (int) floor(($used / $quantity) * 100))
                                : 0;

                            $isFull = $quantity > 0 && $used >= $quantity;
                        @endphp
                        <tr>
                            <!-- MÃ KHUYẾN MÃI -->
                            <td>
                                <strong class="vc-code">
                                    {{ $promotion->code }}
                                </strong>
                            </td>

                            <!-- TÊN KHUYẾN MÃI -->
                            <td>
                                <strong class="vc-name">
                                    {{ $promotion->name }}
                                </strong>
                            </td>

                            <!-- LOẠI VÀ GIÁ TRỊ -->
                            <td>
                                <strong class="vc-discount">
                                    {{ $discountText }}
                                </strong>
                                <span class="vc-type {{ $typeClass }}">
                                    <i class="fa-solid {{ $typeIcon }}"></i>
                                    {{ $typeLabel }}
                                </span>
                            </td>

                            <!-- ĐƠN TỐI THIỂU -->
                            <td>
                                <span class="vc-min-price">
                                    {{ number_format($promotion->min_order_value, 0, ',', '.') }}đ
                                </span>
                            </td>

                            <!-- SỐ LƯỢNG ĐÃ SỬ DỤNG -->
                            <td>
                                <div class="vc-usage">
                                    <div class="vc-usage-text">
                                        <strong>{{ $used }} / {{ $quantity }}</strong>
                                        <span class="vc-usage-percent">
                                            {{ $usagePercent }}%
                                        </span>
                                    </div>
                                    <div class="vc-progress" role="progressbar"
                                         aria-label="Tỷ lệ sử dụng khuyến mãi"
                                         aria-valuemin="0" aria-valuemax="100"
                                         aria-valuenow="{{ $usagePercent }}">
                                        <div class="vc-progress-bar {{ $isFull ? 'is-full' : '' }}"
                                         @style(['width: ' . $usagePercent . '%'])>
                                        </div>
                                    </div>
                                    <small class="vc-usage-note">
                                        {{ $isFull ? 'Đã dùng hết' : 'Còn '.$remaining.' lượt' }}
                                    </small>
                                </div>
                            </td>

                            <!-- THỜI HẠN -->
                            <td>
                                <div class="vc-date">
                                    <i class="fa-regular fa-calendar"></i>
                                    {{ $promotion->start_date?->format('d/m/Y') ?? '—' }}
                                </div>
                                <div class="vc-end-date">
                                    Đến {{ $promotion->end_date?->format('d/m/Y') ?? '—' }}
                                </div>
                            </td>

                            <!-- TRẠNG THÁI -->
                            <td>
                                <span class="vc-status {{ $statusClass }}">
                                    {{ $statusText }}
                                </span>
                            </td>

                            <!-- THAO TÁC -->
                            @if ($isAdmin)
                            <td>
                                <div class="vc-actions">
                                    <a href="{{ route('admin.promotions.edit', $promotion) }}"
                                       class="vc-action-button vc-action-edit"
                                       title="Chỉnh sửa mã khuyến mãi"
                                       aria-label="Chỉnh sửa {{ $promotion->code }}">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <form action="{{ route('admin.promotions.destroy', $promotion) }}"
                                          method="POST"
                                          class="vc-action-form vc-delete-form"
                                          data-code="{{ $promotion->code }}"
                                          data-name="{{ $promotion->name }}"
                                          data-value="{{ $discountText }}"
                                          data-used="{{ $used }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="vc-action-button vc-action-delete"
                                                title="Xóa mã khuyến mãi"
                                                aria-label="Xóa {{ $promotion->code }}">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 8 : 7 }}" class="vc-empty">
                                <div class="vc-empty-icon">
                                    <i class="fa-solid fa-ticket"></i>
                                </div>
                                <h3>Không tìm thấy mã khuyến mãi</h3>
                                <p>Chưa có mã khuyến mãi phù hợp với điều kiện tìm kiếm.</p>
                                <div class="vc-empty-actions">
                                    <a href="{{ route('admin.promotions.index') }}" class="vc-button vc-button-secondary">
                                        <i class="fa-solid fa-rotate-left"></i> Xóa bộ lọc
                                    </a>
                                    <a href="{{ route('admin.promotions.create') }}" class="vc-add-button">
                                        <i class="fa-solid fa-plus"></i> Thêm mã khuyến mãi
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- PHÂN TRANG -->
        <div class="vc-pagination">
            <div class="vc-pagination-info">
                @if($promotions->count() > 0)
                    Hiển thị
                    <strong>{{ $promotions->firstItem() }} - {{ $promotions->lastItem() }}</strong>
                    trong tổng số
                    <strong>{{ $promotions->total() }}</strong>
                    mã khuyến mãi
                @else
                    Không có mã khuyến mãi trên trang này
                @endif
            </div>
            <div class="admin-pagination">
                {{ $promotions->withQueryString()->links('admin.pagination') }}
            </div>
        </div>
    </section>

    <!-- POPUP XÁC NHẬN XÓA -->
    <dialog class="vc-modal" id="vcDeleteModal"
            aria-labelledby="vcModalTitle"
            aria-describedby="vcModalDescription">
        <button type="button" class="vc-modal-close" id="vcModalClose" aria-label="Đóng">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div class="vc-modal-icon">
            <i class="fa-solid fa-trash-can"></i>
        </div>
        <h2 class="vc-modal-title" id="vcModalTitle">
            Xác nhận xóa khuyến mãi
        </h2>
        <p class="vc-modal-description" id="vcModalDescription">
            Bạn có chắc chắn muốn xóa mã khuyến mãi này không?
        </p>
        <div class="vc-modal-voucher">
            <div class="vc-modal-ticket">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <div class="vc-modal-voucher-info">
                <strong class="vc-modal-code" id="vcModalCode"></strong>
                <span class="vc-modal-name" id="vcModalName"></span>
                <small class="vc-modal-value" id="vcModalValue"></small>
            </div>
        </div>
        <div class="vc-modal-warning" id="vcModalWarning">
            Mã khuyến mãi có thể bị xóa khỏi hệ thống.
        </div>
        <div class="vc-modal-actions">
            <button type="button" class="vc-modal-button vc-modal-cancel"
                    id="vcModalCancel" autofocus>
                Hủy bỏ
            </button>
            <button type="button" class="vc-modal-button vc-modal-confirm"
                    id="vcModalConfirm">
                <i class="fa-solid fa-trash-can"></i> Xác nhận xóa
            </button>
        </div>
    </dialog>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('vcDeleteModal');
        const modalCode = document.getElementById('vcModalCode');
        const modalName = document.getElementById('vcModalName');
        const modalValue = document.getElementById('vcModalValue');
        const modalWarning = document.getElementById('vcModalWarning');
        const closeButton = document.getElementById('vcModalClose');
        const cancelButton = document.getElementById('vcModalCancel');
        const confirmButton = document.getElementById('vcModalConfirm');
        const deleteForms = document.querySelectorAll('.vc-delete-form');

        let selectedForm = null;
        let previousFocus = null;
        let submitting = false;

        // MỞ POPUP XÁC NHẬN
        function openDeleteModal(form) {
            if (submitting || modal.open) return;

            selectedForm = form;
            previousFocus = document.activeElement;

            modalCode.textContent = form.dataset.code || '';
            modalName.textContent = form.dataset.name || '';
            modalValue.textContent = form.dataset.value || '';

            const used = Number(form.dataset.used) || 0;

            if (used > 0) {
                modalWarning.textContent =
                    'Mã khuyến mãi này đã được sử dụng ' + used +
                    ' lượt. Hệ thống có thể từ chối xóa nếu mã có liên kết với dữ liệu đơn hàng.';
            } else {
                modalWarning.textContent =
                    'Mã khuyến mãi có thể bị xóa khỏi hệ thống và khách hàng sẽ không thể tiếp tục sử dụng mã này.';
            }

            confirmButton.disabled = false;
            cancelButton.disabled = false;
            closeButton.disabled = false;

            confirmButton.innerHTML =
                '<i class="fa-solid fa-trash-can"></i> Xác nhận xóa';

            modal.showModal();
            cancelButton.focus();
        }

        // ĐÓNG POPUP
        function closeDeleteModal() {
            if (!submitting && modal.open) {
                modal.close();
            }
        }

        modal.addEventListener('close', function () {
            selectedForm = null;
            if (previousFocus) {
                previousFocus.focus();
                previousFocus = null;
            }
        });

        // CHẶN GỬI FORM KHI CHƯA XÁC NHẬN
        deleteForms.forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (submitting) return;

                if (typeof modal.showModal !== 'function') {
                    const confirmed = window.confirm(
                        'Bạn có chắc chắn muốn xóa mã ' +
                        form.dataset.code + ' không?'
                    );

                    if (confirmed) {
                        submitting = true;
                        HTMLFormElement.prototype.submit.call(form);
                    }
                    return;
                }

                openDeleteModal(form);
            });
        });

        // HỦY THAO TÁC
        closeButton.addEventListener('click', closeDeleteModal);
        cancelButton.addEventListener('click', closeDeleteModal);

        modal.addEventListener('cancel', function (event) {
            if (submitting) event.preventDefault();
        });

        modal.addEventListener('click', function (event) {
            if (event.target !== modal) return;

            const rect = modal.getBoundingClientRect();
            const outside =
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom;

            if (outside) {
                closeDeleteModal();
            }
        });

        // XÁC NHẬN XÓA
        confirmButton.addEventListener('click', function () {
            if (!selectedForm || submitting) return;

            submitting = true;
            confirmButton.disabled = true;
            cancelButton.disabled = true;
            closeButton.disabled = true;

            confirmButton.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

            const actionButton = selectedForm.querySelector('button[type="submit"]');
            if (actionButton) {
                actionButton.disabled = true;
            }

            HTMLFormElement.prototype.submit.call(selectedForm);
        });

        // KHÔI PHỤC KHI QUAY LẠI TRANG
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;

            submitting = false;
            selectedForm = null;

            if (modal.open) {
                modal.close();
            }

            deleteForms.forEach(function (form) {
                const button = form.querySelector('button[type="submit"]');
                if (button) button.disabled = false;
            });

            confirmButton.disabled = false;
            cancelButton.disabled = false;
            closeButton.disabled = false;
        });
    });
</script>
@endsection