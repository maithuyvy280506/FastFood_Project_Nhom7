@extends('layouts.app')

@section('content')
@php
    $title = 'Quản lý khách hàng';
    $isAdmin = (int) session('user_role', 0) === 1;
    $statusTabs = [
        ['value' => null, 'label' => 'Tất cả'],
        ['value' => 'active', 'label' => 'Đang hoạt động'],
        ['value' => 'inactive', 'label' => 'Đã khóa'],
    ];
@endphp

<style>
    /* CẤU HÌNH CHUNG */
    .admin-page.cus-page {
        --cus-primary: #d65c43;
        --cus-text: #293548;
        --cus-muted: #8490a3;
        --cus-border: #e7eaf0;
        display: flex;
        flex-direction: column;
        gap: 20px;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.5;
        color: var(--cus-text);
    }
    .cus-page *, .cus-page *::before, .cus-page *::after {
        box-sizing: border-box;
    }
    .cus-page input, .cus-page button {
        font-family: inherit;
    }
    .cus-page [hidden] {
        display: none !important;
    }

    /* TIÊU ĐỀ */
    .cus-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        width: 100%;
        padding: 20px 24px;
        margin: 0;
        background: #fff;
        border: 1px solid var(--cus-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
    }
    .cus-header h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.4;
        color: var(--cus-text);
    }
    .cus-total-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 14px;
        background: #fff1e9;
        color: var(--cus-primary);
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* THÔNG BÁO */
    .cus-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 13px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
    }
    .cus-alert-success {
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }
    .cus-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    /* KHỐI DANH SÁCH */
    .cus-panel {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        margin: 0;
        background: #fff;
        border: 1px solid var(--cus-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
        overflow: hidden;
    }
    .cus-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 18px 22px;
        border-bottom: 1px solid var(--cus-border);
    }
    .cus-panel-heading h2 {
        margin: 0;
        color: var(--cus-text);
        font-size: 17px;
        font-weight: 700;
    }

    /* TÌM KIẾM */
    .cus-search {
        position: relative;
        width: 260px;
        max-width: 100%;
    }
    .cus-search i {
        position: absolute;
        top: 50%;
        left: 13px;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    .cus-search-input {
        display: block;
        width: 100%;
        height: 40px;
        padding: 10px 12px 10px 36px;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        background: #fff;
        color: var(--cus-text);
        font-size: 13px;
        outline: none;
        transition: .2s;
    }
    .cus-search-input::placeholder {
        color: #94a3b8;
    }
    .cus-search-input:focus {
        border-color: var(--cus-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.1);
    }

    /* BỘ LỌC TRẠNG THÁI */
    .cus-tabs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        padding: 12px 22px;
        border-bottom: 1px solid var(--cus-border);
    }
    .cus-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 9px 15px;
        border: 1px solid transparent;
        border-radius: 7px;
        background: transparent;
        color: #64748b;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
        transition: .2s;
    }
    .cus-tab:hover {
        background: #f8fafc;
        color: var(--cus-primary);
        text-decoration: none;
    }
    .cus-tab.is-active {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--cus-primary);
        font-weight: 600;
    }

    /* BẢNG KHÁCH HÀNG */
    .cus-table-scroll {
        display: block;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow-x: auto;
    }
    .cus-table {
        width: 100%;
        min-width: 880px;
        table-layout: fixed;
        border-collapse: collapse;
        border-spacing: 0;
        font-size: 12px;
        margin: 0;
    }
    .cus-table thead {
        background: #f8fafc;
    }
    .cus-table th {
        padding: 14px 8px;
        border-bottom: 1px solid var(--cus-border);
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        text-align: left;
        line-height: 1.5;
        white-space: normal;
    }
    .cus-table td {
        padding: 14px 8px;
        border-bottom: 1px solid #eef0f4;
        color: var(--cus-text);
        font-size: 12px;
        line-height: 1.6;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }
    .cus-table tbody tr {
        background: #fff;
        transition: background .15s;
    }
    .cus-table tbody tr:hover {
        background: #fffaf7;
    }
    .cus-table tbody tr:last-child td {
        border-bottom: none;
    }
    .cus-center {
        text-align: center !important;
    }

    /* KÍCH THƯỚC CỘT */
    .cus-col-number {
        width: 4%;
    }
    .cus-col-code {
        width: 9%;
    }
    .cus-col-name {
        width: 17%;
    }
    .cus-col-phone {
        width: 11%;
    }
    .cus-col-email {
        width: 17%;
    }
    .cus-col-address {
        width: 18%;
    }
    .cus-col-status {
        width: 10%;
    }
    .cus-col-date {
        width: 8%;
    }
    .cus-col-action {
        width: 6%;
    }

    /* SỐ THỨ TỰ VÀ MÃ KHÁCH HÀNG */
    .cus-row-number {
        color: #8490a3;
        font-size: 12px;
        font-weight: 500;
    }
    .cus-code {
        display: block;
        color: var(--cus-primary);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* HỌ VÀ TÊN */
    .cus-name {
        display: block;
        width: 100%;
        min-width: 0;
        color: var(--cus-text);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.5;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    /* SỐ ĐIỆN THOẠI */
    .cus-phone {
        display: block;
        color: #465367;
        font-size: 12px;
        white-space: nowrap;
    }

    /* EMAIL */
    .cus-email {
        display: block;
        width: 100%;
        min-width: 0;
        font-size: 12px;
        color: #465367;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    /* ĐỊA CHỈ */
    .cus-address {
        display: block;
        width: 100%;
        min-width: 0;
        max-width: 100%;
        font-size: 12px;
        line-height: 1.6;
        color: #64748b;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    /* TRẠNG THÁI */
    .cus-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        max-width: 100%;
        padding: 6px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
        line-height: 1.4;
        white-space: nowrap;
    }
    .cus-status::before {
        content: '';
        width: 6px;
        height: 6px;
        background: currentColor;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .cus-status-active {
        background: #e9f9ef;
        color: #15803d;
    }
    .cus-status-inactive {
        background: #feecec;
        color: #dc2626;
    }

    /* NGÀY TẠO */
    .cus-date {
        display: block;
        color: #64748b;
        font-size: 11px;
        white-space: nowrap;
    }

    /* NÚT KHÓA VÀ MỞ KHÓA */
    .cus-action-form {
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        padding: 0;
        width: 100%;
    }
    .cus-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        min-width: 32px;
        height: 32px;
        padding: 0;
        border-radius: 7px;
        font-size: 12px;
        cursor: pointer;
        transition: .2s;
    }
    .cus-action-lock {
        background: #fff5f5;
        border: 1px solid #fecaca;
        color: #dc2626;
    }
    .cus-action-lock:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: #fff;
    }
    .cus-action-unlock {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }
    .cus-action-unlock:hover {
        background: #15803d;
        border-color: #15803d;
        color: #fff;
    }
    .cus-action-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* CỐ ĐỊNH CỘT THAO TÁC */
    .cus-table th:last-child,
    .cus-table td:last-child:not([colspan]) {
        position: sticky;
        right: 0;
        text-align: center;
        background: #fff;
        z-index: 2;
    }
    .cus-table th:last-child {
        background: #f8fafc;
        z-index: 3;
    }
    .cus-table tbody tr:hover td:last-child:not([colspan]) {
        background: #fffaf7;
    }

    /* DANH SÁCH TRỐNG */
    .cus-empty-state {
        padding: 50px 20px !important;
        text-align: center;
    }
    .cus-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 65px;
        height: 65px;
        margin: 0 auto 15px;
        background: #fff1e9;
        color: var(--cus-primary);
        border-radius: 50%;
        font-size: 25px;
    }
    .cus-empty-title {
        margin: 0 0 6px;
        color: var(--cus-text);
        font-size: 16px;
        font-weight: 600;
    }
    .cus-empty-description {
        margin: 0;
        color: var(--cus-muted);
        font-size: 13px;
    }

    /* PHÂN TRANG */
    .cus-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 15px 22px;
        background: #fff;
        border-top: 1px solid var(--cus-border);
    }
    .cus-pagination-info {
        color: var(--cus-muted);
        font-size: 12px;
    }
    .cus-pagination-info strong {
        color: var(--cus-text);
        font-weight: 600;
    }
    .cus-pagination .admin-pagination {
        display: flex;
        align-items: center;
        padding: 0;
        margin: 0;
        border: none;
    }
    .cus-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .cus-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 5px 10px;
        border: 1px solid var(--cus-border);
        border-radius: 7px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
        text-decoration: none;
    }
    .cus-pagination .page-link:hover {
        background: #fff1e9;
        color: var(--cus-primary);
        border-color: #ffdfcc;
    }
    .cus-pagination .page-item.active .page-link {
        background: var(--cus-primary);
        border-color: var(--cus-primary);
        color: #fff;
    }

    /* POPUP XÁC NHẬN */
    .cus-modal {
        position: fixed;
        inset: 0;
        width: min(430px, calc(100% - 30px));
        max-height: calc(100vh - 40px);
        margin: auto;
        padding: 28px 26px;
        border: 1px solid var(--cus-border);
        border-radius: 16px;
        background: #fff;
        color: var(--cus-text);
        text-align: center;
        box-shadow: 0 20px 60px rgba(15,23,42,.2);
        overflow-y: auto;
    }
    .cus-modal::backdrop {
        background: rgba(15,23,42,.52);
        backdrop-filter: blur(3px);
    }
    .cus-modal[open] {
        animation: cusModalShow .2s ease-out;
    }
    @keyframes cusModalShow {
        from {
            opacity: 0;
            transform: translateY(10px) scale(.96);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    .cus-modal-close {
        position: absolute;
        top: 12px;
        right: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: none;
        border-radius: 7px;
        background: transparent;
        color: #94a3b8;
        font-size: 16px;
        cursor: pointer;
    }
    .cus-modal-close:hover {
        background: #f1f5f9;
        color: #475569;
    }
    .cus-modal-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        height: 70px;
        margin: 0 auto 18px;
        border-radius: 50%;
        font-size: 27px;
    }
    .cus-modal-icon-lock {
        background: #feecec;
        color: #dc2626;
    }
    .cus-modal-icon-unlock {
        background: #e9f9ef;
        color: #15803d;
    }
    .cus-modal-title {
        margin: 0 0 10px;
        color: var(--cus-text);
        font-size: 21px;
        font-weight: 700;
        line-height: 1.4;
    }
    .cus-modal-description {
        margin: 0 0 18px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }
    .cus-modal-customer {
        padding: 15px;
        margin-bottom: 16px;
        background: #f8fafc;
        border: 1px solid var(--cus-border);
        border-radius: 9px;
    }
    .cus-modal-name {
        display: block;
        color: var(--cus-text);
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .cus-modal-code {
        display: block;
        margin-top: 5px;
        color: var(--cus-muted);
        font-size: 12px;
    }
    .cus-modal-warning {
        padding: 12px;
        margin-bottom: 22px;
        border-radius: 8px;
        font-size: 12px;
        line-height: 1.7;
    }
    .cus-warning-lock {
        background: #fff5f5;
        color: #b91c1c;
    }
    .cus-warning-unlock {
        background: #f0fdf4;
        color: #15803d;
    }
    .cus-modal-actions {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 10px;
    }
    .cus-modal-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 42px;
        padding: 10px 12px;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
    }
    .cus-modal-cancel {
        background: #fff;
        border-color: #dce1e9;
        color: #64748b;
    }
    .cus-modal-cancel:hover {
        background: #f1f5f9;
    }
    .cus-confirm-lock {
        background: #dc2626;
        border-color: #dc2626;
        color: #fff;
    }
    .cus-confirm-lock:hover:not(:disabled) {
        background: #b91c1c;
    }
    .cus-confirm-unlock {
        background: #15803d;
        border-color: #15803d;
        color: #fff;
    }
    .cus-confirm-unlock:hover:not(:disabled) {
        background: #166534;
    }
    .cus-modal-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* RESPONSIVE */
    @media (max-width: 1300px) {
        .cus-table th, .cus-table td {
            padding: 12px 6px;
        }
        .cus-header {
            padding: 18px 20px;
        }
        .cus-panel-heading {
            padding: 16px 18px;
        }
    }
    @media (max-width: 768px) {
        .admin-page.cus-page {
            gap: 14px;
        }
        .cus-header {
            padding: 16px;
        }
        .cus-header h1 {
            font-size: 18px;
        }
        .cus-panel-heading {
            padding: 15px;
        }
        .cus-search {
            width: 100%;
        }
        .cus-tabs {
            padding: 10px 12px;
            gap: 5px;
        }
        .cus-tab {
            font-size: 12px;
            padding: 8px 10px;
        }
        .cus-pagination {
            padding: 13px 15px;
        }
    }
    @media (max-width: 480px) {
        .cus-total-count {
            font-size: 12px;
            padding: 8px 10px;
        }
        .cus-pagination {
            justify-content: center;
        }
        .cus-pagination-info {
            width: 100%;
            text-align: center;
        }
        .cus-modal {
            padding: 25px 18px;
        }
        .cus-modal-title {
            font-size: 19px;
        }
    }
</style>

<div class="admin-page cus-page">
    <!-- TIÊU ĐỀ -->
    <div class="cus-header">
        <h1>DANH SÁCH KHÁCH HÀNG</h1>
        <div class="cus-total-count">
            <i class="fa-solid fa-users"></i>
            {{ $customers->total() }} khách hàng
        </div>
    </div>

    <!-- THÔNG BÁO -->
    @if(session('success'))
        <div class="cus-alert cus-alert-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="cus-alert cus-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="cus-alert cus-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <!-- DANH SÁCH KHÁCH HÀNG -->
    <section class="cus-panel">
        <div class="cus-panel-heading">
            <h2>Thông tin khách hàng</h2>
            <div class="cus-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search"
                       class="cus-search-input"
                       id="customerSearch"
                       placeholder="Tìm trên trang hiện tại..."
                       aria-label="Tìm kiếm khách hàng">
            </div>
        </div>

        <!-- BỘ LỌC -->
        <div class="cus-tabs" aria-label="Lọc trạng thái khách hàng">
            @foreach($statusTabs as $statusTab)
                @php
                    $isActive = $activeStatus === $statusTab['value'];
                    $tabQuery = $statusTab['value'] === null
                        ? []
                        : ['status' => $statusTab['value']];
                @endphp
                <a href="{{ route('admin.customers.index', $tabQuery) }}"
                   class="cus-tab {{ $isActive ? 'is-active' : '' }}"
                   @if($isActive) aria-current="page" @endif>
                    {{ $statusTab['label'] }}
                </a>
            @endforeach
        </div>

        <!-- BẢNG KHÁCH HÀNG -->
        <div class="cus-table-scroll">
            <table class="cus-table">
                <colgroup>
                    <col class="cus-col-number">
                    <col class="cus-col-code">
                    <col class="cus-col-name">
                    <col class="cus-col-phone">
                    <col class="cus-col-email">
                    <col class="cus-col-address">
                    <col class="cus-col-status">
                    <col class="cus-col-date">
                    <col class="cus-col-action">
                </colgroup>
                <thead>
                    <tr>
                        <th class="cus-center">STT</th>
                        <th>Mã KH</th>
                        <th>Họ và tên</th>
                        <th>Số điện thoại</th>
                        <th>Email</th>
                        <th>Địa chỉ</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                        @if ($isAdmin)
                            <th class="cus-center">Thao tác</th>
                        @endif
                    </tr>
                </thead>
                <tbody id="customerTableBody">
                    @forelse($customers as $customer)
                        @php
                            $rowNumber = $customers->firstItem() + $loop->index;
                            $customerCode = 'KH'.str_pad((string) $customer->id_user, 3, '0', STR_PAD_LEFT);
                            $customerName = mb_strtoupper($customer->name ?? 'Khách hàng', 'UTF-8');
                            $isCustomerActive = (bool) $customer->status;
                        @endphp
                        <tr class="cus-table-row"
                            data-code="{{ $customerCode }}"
                            data-name="{{ $customerName }}"
                            data-phone="{{ $customer->phone }}"
                            data-email="{{ $customer->email }}"
                            data-address="{{ $customer->address }}">

                            <td class="cus-center">
                                <span class="cus-row-number">{{ $rowNumber }}</span>
                            </td>
                            <td>
                                <strong class="cus-code">{{ $customerCode }}</strong>
                            </td>
                            <td>
                                <strong class="cus-name">{{ $customerName }}</strong>
                            </td>
                            <td>
                                <span class="cus-phone">{{ $customer->phone ?: '—' }}</span>
                            </td>
                            <td>
                                <span class="cus-email" title="{{ $customer->email }}">
                                    {{ $customer->email ?: '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="cus-address" title="{{ $customer->address ?: 'Chưa cập nhật địa chỉ' }}">
                                    {{ $customer->address ?: '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="cus-status {{ $isCustomerActive ? 'cus-status-active' : 'cus-status-inactive' }}">
                                    {{ $isCustomerActive ? 'Hoạt động' : 'Đã khóa' }}
                                </span>
                            </td>
                            <td>
                                <span class="cus-date">
                                    {{ $customer->created_at?->format('d/m/Y') ?? '—' }}
                                </span>
                            </td>
                            @if ($isAdmin)
                                <td class="cus-center">
                                    <form action="{{ route('admin.customers.toggle-status', $customer->id_user) }}"
                                          method="POST"
                                          class="cus-action-form"
                                          data-customer-name="{{ $customerName }}"
                                          data-customer-code="{{ $customerCode }}"
                                          data-action="{{ $isCustomerActive ? 'lock' : 'unlock' }}">
                                        @csrf
                                        <button type="submit"
                                                class="cus-action-button {{ $isCustomerActive ? 'cus-action-lock' : 'cus-action-unlock' }}"
                                                title="{{ $isCustomerActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}"
                                                aria-label="{{ $isCustomerActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}">
                                            <i class="fa-solid {{ $isCustomerActive ? 'fa-lock' : 'fa-lock-open' }}"></i>
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 9 : 8 }}" class="cus-empty-state">
                                <div class="cus-empty-icon">
                                    <i class="fa-solid fa-users"></i>
                                </div>
                                <h3 class="cus-empty-title">Chưa có khách hàng</h3>
                                <p class="cus-empty-description">
                                    Không có khách hàng phù hợp với trạng thái đã chọn.
                                </p>
                            </td>
                        </tr>
                    @endforelse

                    <!-- KHÔNG TÌM THẤY KẾT QUẢ -->
                    <tr id="customerSearchEmpty" hidden>
                        <td colspan="{{ $isAdmin ? 9 : 8 }}" class="cus-empty-state">
                            <div class="cus-empty-icon">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </div>
                            <h3 class="cus-empty-title">Không tìm thấy khách hàng</h3>
                            <p class="cus-empty-description">
                                Vui lòng thử tìm kiếm bằng từ khóa khác.
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- PHÂN TRANG -->
        <div class="cus-pagination">
            <span class="cus-pagination-info" id="customerPaginationInfo">
                @if($customers->count() > 0)
                    Hiển thị
                    <strong>{{ $customers->firstItem() }} - {{ $customers->lastItem() }}</strong>
                    trong tổng số
                    <strong>{{ $customers->total() }}</strong>
                    khách hàng
                @else
                    Không có khách hàng trên trang này
                @endif
            </span>
            <div class="admin-pagination">
                {{ $customers->withQueryString()->links('admin.pagination') }}
            </div>
        </div>
    </section>

    <!-- POPUP XÁC NHẬN KHÓA / MỞ KHÓA -->
    <dialog class="cus-modal"
            id="customerConfirmModal"
            aria-labelledby="customerModalTitle"
            aria-describedby="customerModalDescription">

        <button type="button"
                class="cus-modal-close"
                id="customerModalClose"
                aria-label="Đóng hộp thoại">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div class="cus-modal-icon cus-modal-icon-lock" id="customerModalIcon">
            <i class="fa-solid fa-lock"></i>
        </div>

        <h2 class="cus-modal-title" id="customerModalTitle">
            Xác nhận khóa tài khoản
        </h2>
        <p class="cus-modal-description" id="customerModalDescription">
            Bạn có chắc chắn muốn thực hiện thao tác này không?
        </p>

        <div class="cus-modal-customer">
            <strong class="cus-modal-name" id="customerModalName"></strong>
            <span class="cus-modal-code" id="customerModalCode"></span>
        </div>

        <div class="cus-modal-warning cus-warning-lock" id="customerModalWarning"></div>

        <div class="cus-modal-actions">
            <button type="button"
                    class="cus-modal-button cus-modal-cancel"
                    id="customerModalCancel"
                    autofocus>
                Hủy bỏ
            </button>
            <button type="button"
                    class="cus-modal-button cus-confirm-lock"
                    id="customerModalConfirm">
                <i class="fa-solid fa-lock"></i> Xác nhận khóa
            </button>
        </div>
    </dialog>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        /* TÌM KIẾM KHÁCH HÀNG */
        const searchInput = document.getElementById('customerSearch');
        const customerRows = Array.from(document.querySelectorAll('.cus-table-row'));
        const searchEmpty = document.getElementById('customerSearchEmpty');
        const paginationInfo = document.getElementById('customerPaginationInfo');
        const originalPaginationText = paginationInfo.textContent.trim().replace(/\s+/g, ' ');

        function normalizeText(value) {
            return String(value || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .trim();
        }

        function filterCustomers() {
            const keyword = normalizeText(searchInput.value);
            let visibleCount = 0;

            customerRows.forEach(function (row) {
                const searchContent = normalizeText([
                    row.dataset.code,
                    row.dataset.name,
                    row.dataset.phone,
                    row.dataset.email,
                    row.dataset.address
                ].join(' '));

                const matched = searchContent.includes(keyword);
                row.hidden = !matched;

                if (matched) {
                    visibleCount++;
                }
            });

            searchEmpty.hidden =
                !keyword ||
                customerRows.length === 0 ||
                visibleCount > 0;

            if (keyword) {
                paginationInfo.textContent =
                    'Tìm thấy ' + visibleCount + ' khách hàng trên trang hiện tại';
            } else {
                paginationInfo.textContent = originalPaginationText;
            }
        }

        searchInput.addEventListener('input', filterCustomers);

        /* KHAI BÁO POPUP */
        const modal = document.getElementById('customerConfirmModal');
        const modalTitle = document.getElementById('customerModalTitle');
        const modalDescription = document.getElementById('customerModalDescription');
        const modalIcon = document.getElementById('customerModalIcon');
        const modalName = document.getElementById('customerModalName');
        const modalCode = document.getElementById('customerModalCode');
        const modalWarning = document.getElementById('customerModalWarning');
        const closeButton = document.getElementById('customerModalClose');
        const cancelButton = document.getElementById('customerModalCancel');
        const confirmButton = document.getElementById('customerModalConfirm');
        const actionForms = document.querySelectorAll('.cus-action-form');

        let selectedForm = null;
        let submitting = false;
        let previousFocus = null;

        /* MỞ POPUP */
        function openConfirmModal(form) {
            if (submitting || modal.open) return;

            selectedForm = form;
            previousFocus = document.activeElement;

            const isLock = form.dataset.action === 'lock';

            modalName.textContent = form.dataset.customerName;
            modalCode.textContent = 'Mã khách hàng: ' + form.dataset.customerCode;

            if (isLock) {
                modalTitle.textContent = 'Xác nhận khóa tài khoản';
                modalDescription.textContent =
                    'Bạn có chắc chắn muốn khóa tài khoản khách hàng này không?';

                modalIcon.className = 'cus-modal-icon cus-modal-icon-lock';
                modalIcon.innerHTML = '<i class="fa-solid fa-lock"></i>';

                modalWarning.className = 'cus-modal-warning cus-warning-lock';
                modalWarning.textContent =
                    'Tài khoản sẽ được chuyển sang trạng thái đã khóa. Bạn có thể mở khóa lại khi cần thiết.';

                confirmButton.className = 'cus-modal-button cus-confirm-lock';
                confirmButton.innerHTML =
                    '<i class="fa-solid fa-lock"></i> Xác nhận khóa';
            } else {
                modalTitle.textContent = 'Xác nhận mở khóa tài khoản';
                modalDescription.textContent =
                    'Bạn có chắc chắn muốn mở khóa tài khoản khách hàng này không?';

                modalIcon.className = 'cus-modal-icon cus-modal-icon-unlock';
                modalIcon.innerHTML = '<i class="fa-solid fa-lock-open"></i>';

                modalWarning.className = 'cus-modal-warning cus-warning-unlock';
                modalWarning.textContent =
                    'Tài khoản sẽ được chuyển về trạng thái hoạt động.';

                confirmButton.className = 'cus-modal-button cus-confirm-unlock';
                confirmButton.innerHTML =
                    '<i class="fa-solid fa-lock-open"></i> Xác nhận mở khóa';
            }

            confirmButton.disabled = false;
            cancelButton.disabled = false;
            closeButton.disabled = false;

            modal.showModal();
            cancelButton.focus();
        }

        /* ĐÓNG POPUP */
        function closeConfirmModal() {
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

        /* CHẶN GỬI FORM KHI CHƯA XÁC NHẬN */
        actionForms.forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();

                if (submitting) return;

                if (typeof modal.showModal !== 'function') {
                    const action = form.dataset.action === 'lock'
                        ? 'khóa'
                        : 'mở khóa';

                    if (window.confirm('Bạn có chắc chắn muốn ' + action + ' tài khoản này không?')) {
                        submitting = true;
                        HTMLFormElement.prototype.submit.call(form);
                    }
                    return;
                }

                openConfirmModal(form);
            });
        });

        /* HỦY THAO TÁC */
        cancelButton.addEventListener('click', closeConfirmModal);
        closeButton.addEventListener('click', closeConfirmModal);

        modal.addEventListener('cancel', function (event) {
            if (submitting) {
                event.preventDefault();
            }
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
                closeConfirmModal();
            }
        });

        /* XÁC NHẬN KHÓA / MỞ KHÓA */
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

        /* KHÔI PHỤC KHI QUAY LẠI TRANG */
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;

            submitting = false;
            selectedForm = null;

            if (modal.open) {
                modal.close();
            }

            actionForms.forEach(function (form) {
                const button = form.querySelector('button[type="submit"]');

                if (button) {
                    button.disabled = false;
                }
            });

            confirmButton.disabled = false;
            cancelButton.disabled = false;
            closeButton.disabled = false;
            filterCustomers();
        });
    });
</script>
@endsection