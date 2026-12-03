@extends('layouts.app')

@section('content')
@php
    $title = 'Quản lý nhân viên';

    $statusTabs = [
        [
            'value' => null,
            'label' => 'Tất cả',
            'icon' => ''
        ],
        [
            'value' => 'active',
            'label' => 'Đang hoạt động',
            'icon' => ''
        ],
        [
            'value' => 'inactive',
            'label' => 'Đã khóa',
            'icon' => ''
        ],
    ];
@endphp

<style>
    /* ==================== CẤU HÌNH CHUNG ==================== */

    .st-page {
        --st-primary: #d65c43;
        --st-text: #293548;
        --st-muted: #8490a3;
        --st-border: #e7eaf0;
        --st-background: #f8fafc;

        width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
        color: var(--st-text);
    }

    .st-page *,
    .st-page *::before,
    .st-page *::after {
        box-sizing: border-box;
    }

    .st-page input,
    .st-page button,
    .st-page select {
        font-family: inherit;
    }

    .st-page [hidden] {
        display: none !important;
    }

    /* ==================== TIÊU ĐỀ ==================== */

    .st-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 22px 24px;
        margin-bottom: 22px;
        background: #ffffff;
        border: 1px solid var(--st-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
    }

    .st-header h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.4;
        color: var(--st-text);
    }

    .st-header-description {
        margin: 5px 0 0;
        font-size: 13px;
        color: var(--st-muted);
    }

    .st-add-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 43px;
        padding: 11px 18px;
        background: linear-gradient(100deg, #d65c43, #ed954c);
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: .2s;
        box-shadow: 0 4px 10px rgba(214, 92, 67, .15);
    }

    .st-add-button:hover {
        filter: brightness(.96);
        color: #ffffff;
        text-decoration: none;
        transform: translateY(-1px);
    }

    /* ==================== THÔNG BÁO ==================== */

    .st-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        margin-bottom: 18px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 500;
    }

    .st-alert-success {
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }

    .st-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    /* ==================== PANEL DANH SÁCH ==================== */

    .st-panel {
        background: #ffffff;
        border: 1px solid var(--st-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .04);
        overflow: hidden;
    }

    .st-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 20px 24px;
        border-bottom: 1px solid var(--st-border);
    }

    .st-panel-heading h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: var(--st-text);
    }

    .st-panel-description {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        color: var(--st-muted);
    }

    .st-total-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 11px;
        background: #fff1e9;
        color: var(--st-primary);
        border-radius: 7px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* ==================== THANH CÔNG CỤ ==================== */

    .st-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 16px 24px;
        border-bottom: 1px solid var(--st-border);
    }

    .st-tabs {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap;
    }

    .st-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 14px;
        border: 1px solid transparent;
        border-radius: 8px;
        background: transparent;
        color: #64748b;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
        transition: .2s;
    }

    .st-tab:hover {
        background: #f8fafc;
        color: var(--st-primary);
        text-decoration: none;
    }

    .st-tab.is-active {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--st-primary);
        font-weight: 600;
    }

    .st-tab i {
        font-size: 12px;
    }

    /* ==================== TÌM KIẾM ==================== */

    .st-search {
        position: relative;
        width: 265px;
        max-width: 100%;
    }

    .st-search i {
        position: absolute;
        left: 13px;
        top: 14px;
        color: #94a3b8;
        font-size: 13px;
    }

    .st-search-input {
        display: block;
        width: 100%;
        height: 41px;
        padding: 10px 13px 10px 36px;
        background: #ffffff;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        font-size: 13px;
        color: var(--st-text);
        outline: none;
        transition: .2s;
    }

    .st-search-input::placeholder {
        color: #94a3b8;
    }

    .st-search-input:focus {
        border-color: var(--st-primary);
        box-shadow: 0 0 0 3px rgba(214, 92, 67, .10);
    }

    /* ==================== BẢNG NHÂN VIÊN ==================== */

    .st-table-scroll {
        width: 100%;
        overflow-x: auto;
    }

    .st-table {
        width: 100%;
        min-width: 1080px;
        border-collapse: collapse;
        border-spacing: 0;
        font-size: 13px;
    }

    .st-table thead {
        background: #f8fafc;
    }

    .st-table th {
        padding: 15px 16px;
        border-bottom: 1px solid var(--st-border);
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        text-align: left;
        white-space: nowrap;
    }

    .st-table td {
        padding: 17px 16px;
        border-bottom: 1px solid #eef0f4;
        color: var(--st-text);
        vertical-align: middle;
    }

    .st-table tbody tr {
        transition: background .15s;
    }

    .st-table tbody tr:hover {
        background: #fffaf7;
    }

    .st-table tbody tr:last-child td {
        border-bottom: none;
    }

    .st-center {
        text-align: center !important;
    }

    /* ==================== MÃ NHÂN VIÊN ==================== */

    .st-code {
        display: inline-block;
        font-size: 13px;
        font-weight: 700;
        color: var(--st-primary);
        white-space: nowrap;
    }

    .st-username {
        display: block;
        max-width: 150px;
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* ==================== THÔNG TIN NHÂN VIÊN ==================== */

    .st-user {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 165px;
    }

    .st-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: 50%;
        background: #fff1e9;
        color: var(--st-primary);
        font-size: 15px;
        font-weight: 700;
    }

    .st-avatar-admin {
        background: #f3e8ff;
        color: #7c3aed;
    }

    .st-user-info {
        flex: 1;
        min-width: 0;
    }

    .st-name {
        display: block;
        color: var(--st-text);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .st-user-description {
        display: block;
        margin-top: 4px;
        font-size: 11px;
        color: var(--st-muted);
    }

    /* ==================== THÔNG TIN LIÊN HỆ ==================== */

    .st-contact {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: #465367;
        font-size: 12px;
        white-space: nowrap;
    }

    .st-contact i {
        font-size: 11px;
        color: #94a3b8;
        flex-shrink: 0;
    }

    .st-email {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #465367;
        font-size: 12px;
    }

    .st-email i {
        color: #94a3b8;
        flex-shrink: 0;
    }

    .st-email span {
        display: block;
        max-width: 190px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* ==================== VAI TRÒ ==================== */

    .st-role {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 650;
        white-space: nowrap;
    }

    .st-role-admin {
        background: #f3e8ff;
        color: #7c3aed;
    }

    .st-role-staff {
        background: #edf4ff;
        color: #2563eb;
    }

    .st-role-unknown {
        background: #f1f5f9;
        color: #64748b;
    }

    /* ==================== TRẠNG THÁI ==================== */

    .st-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .st-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }

    .st-status-active {
        background: #e9f9ef;
        color: #15803d;
    }

    .st-status-inactive {
        background: #feecec;
        color: #dc2626;
    }

    /* ==================== NGÀY TẠO ==================== */

    .st-date {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: #64748b;
        font-size: 12px;
        white-space: nowrap;
    }

    .st-date i {
        color: #94a3b8;
    }

    /* ==================== THAO TÁC ==================== */

    .st-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-width: 150px;
    }

    .st-action-form {
        margin: 0;
    }

    .st-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 34px;
        padding: 7px 10px;
        border: 1px solid transparent;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: .2s;
    }

    .st-action-edit {
        background: #edf4ff;
        border-color: #dbeafe;
        color: #2563eb;
    }

    .st-action-edit:hover {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        text-decoration: none;
    }

    .st-action-lock {
        background: #fff5f5;
        border-color: #fecaca;
        color: #dc2626;
    }

    .st-action-lock:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    .st-action-unlock {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #15803d;
    }

    .st-action-unlock:hover {
        background: #15803d;
        border-color: #15803d;
        color: #ffffff;
    }

    .st-action-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    .st-admin-protected {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: #94a3b8;
        font-size: 11px;
        white-space: nowrap;
    }

    .st-admin-protected i {
        font-size: 13px;
    }

    /* ==================== TRẠNG THÁI TRỐNG ==================== */

    .st-empty {
        padding: 60px 20px !important;
        text-align: center;
    }

    .st-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        height: 70px;
        margin: 0 auto 15px;
        border-radius: 50%;
        background: #fff1e9;
        color: var(--st-primary);
        font-size: 27px;
    }

    .st-empty-title {
        margin: 0 0 5px;
        font-size: 16px;
        font-weight: 600;
        color: var(--st-text);
    }

    .st-empty-description {
        margin: 0;
        font-size: 13px;
        color: var(--st-muted);
    }

    .st-empty .st-add-button {
        margin-top: 18px;
    }

    /* ==================== PHÂN TRANG ==================== */

    .st-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 19px 24px;
        border-top: 1px solid var(--st-border);
        background: #ffffff;
    }

    .st-pagination-info {
        color: var(--st-muted);
        font-size: 12px;
    }

    .st-pagination-info strong {
        color: var(--st-text);
        font-weight: 600;
    }

    .st-pagination .admin-pagination {
        padding: 0;
        margin: 0;
        border: none;
    }

    .st-pagination .pagination {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 0;
        margin: 0;
        list-style: none;
    }

    .st-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 33px;
        height: 33px;
        padding: 5px 10px;
        border: 1px solid var(--st-border);
        border-radius: 7px;
        background: #ffffff;
        color: #64748b;
        font-size: 12px;
        text-decoration: none;
    }

    .st-pagination .page-link:hover {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--st-primary);
    }

    .st-pagination .page-item.active .page-link {
        background: var(--st-primary);
        border-color: var(--st-primary);
        color: #ffffff;
    }

    /* ==================== POPUP XÁC NHẬN ==================== */

    .st-modal {
        width: min(430px, calc(100% - 30px));
        max-height: calc(100vh - 40px);
        padding: 30px 27px 25px;
        border: 1px solid #e7eaf0;
        border-radius: 16px;
        background: #ffffff;
        color: var(--st-text);
        box-shadow: 0 20px 60px rgba(15, 23, 42, .20);
        text-align: center;
        overflow-y: auto;
    }

    .st-modal::backdrop {
        background: rgba(15, 23, 42, .52);
        backdrop-filter: blur(3px);
    }

    .st-modal[open] {
        animation: stModalShow .2s ease-out;
    }

    @keyframes stModalShow {
        from {
            opacity: 0;
            transform: translateY(10px) scale(.96);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .st-modal-close {
        position: absolute;
        top: 13px;
        right: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: none;
        border-radius: 7px;
        background: transparent;
        color: #94a3b8;
        cursor: pointer;
        font-size: 16px;
    }

    .st-modal-close:hover {
        background: #f1f5f9;
        color: #475569;
    }

    .st-modal-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 72px;
        height: 72px;
        margin: 0 auto 18px;
        border-radius: 50%;
        font-size: 27px;
    }

    .st-modal-icon-lock {
        background: #feecec;
        color: #dc2626;
    }

    .st-modal-icon-unlock {
        background: #e9f9ef;
        color: #15803d;
    }

    .st-modal-title {
        margin: 0 0 10px;
        color: var(--st-text);
        font-size: 21px;
        font-weight: 700;
        line-height: 1.4;
    }

    .st-modal-description {
        margin: 0 0 18px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    .st-modal-user {
        padding: 15px;
        margin-bottom: 16px;
        background: #f8fafc;
        border: 1px solid var(--st-border);
        border-radius: 9px;
    }

    .st-modal-name {
        display: block;
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .st-modal-code {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        color: var(--st-muted);
    }

    .st-modal-warning {
        padding: 12px;
        margin-bottom: 22px;
        border-radius: 8px;
        font-size: 12px;
        line-height: 1.7;
    }

    .st-warning-lock {
        background: #fff5f5;
        color: #b91c1c;
    }

    .st-warning-unlock {
        background: #f0fdf4;
        color: #15803d;
    }

    /* ==================== NÚT POPUP ==================== */

    .st-modal-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .st-modal-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 43px;
        padding: 10px 12px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
    }

    .st-modal-cancel {
        background: #ffffff;
        border: 1px solid #dce1e9;
        color: #64748b;
    }

    .st-modal-cancel:hover {
        background: #f1f5f9;
    }

    .st-confirm-lock {
        background: #dc2626;
        border: 1px solid #dc2626;
        color: #ffffff;
    }

    .st-confirm-lock:hover:not(:disabled) {
        background: #b91c1c;
    }

    .st-confirm-unlock {
        background: #15803d;
        border: 1px solid #15803d;
        color: #ffffff;
    }

    .st-confirm-unlock:hover:not(:disabled) {
        background: #166534;
    }

    .st-modal-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* ==================== RESPONSIVE ==================== */

    @media (max-width: 1100px) {
        .st-table th,
        .st-table td {
            padding: 14px 12px;
        }
    }

    @media (max-width: 768px) {
        .st-header {
            padding: 18px;
        }

        .st-header h1 {
            font-size: 19px;
        }

        .st-panel-heading,
        .st-toolbar {
            padding: 16px;
        }

        .st-search {
            width: 100%;
        }

        .st-tab {
            font-size: 12px;
            padding: 9px 11px;
        }

        .st-pagination {
            padding: 16px;
        }
    }

    @media (max-width: 480px) {
        .st-header h1 {
            font-size: 18px;
        }

        .st-header-description {
            font-size: 12px;
        }

        .st-add-button {
            width: 100%;
        }

        .st-modal {
            padding: 26px 20px 21px;
        }

        .st-modal-title {
            font-size: 19px;
        }

        .st-pagination {
            justify-content: center;
        }

        .st-pagination-info {
            width: 100%;
            text-align: center;
        }
    }
</style>

<div class="admin-page st-page">

    <!-- ==================== TIÊU ĐỀ ==================== -->

    <div class="st-header">

        <div>
            <h1>DANH SÁCH NHÂN VIÊN</h1>
        </div>

        <a
            href="{{ route('admin.users.create') }}"
            class="st-add-button"
        >
            <i class="fa-solid fa-plus"></i>
            Thêm nhân viên
        </a>

    </div>

    <!-- ==================== THÔNG BÁO ==================== -->

    @if(session('success'))

        <div class="st-alert st-alert-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>

    @endif

    @if(session('error'))

        <div class="st-alert st-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>

    @endif

    @if($errors->any())

        <div class="st-alert st-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ $errors->first() }}</span>
        </div>

    @endif

    <!-- ==================== DANH SÁCH NHÂN VIÊN ==================== -->

    <section class="st-panel">

        <div class="st-panel-heading">

            <div>

                <h2>Thông tin nhân viên</h2>

            </div>

            <span class="st-total-count">
                <i class="fa-solid fa-users"></i>
                {{ $users->total() }} tài khoản
            </span>

        </div>

        <!-- ==================== THANH CÔNG CỤ ==================== -->

        <div class="st-toolbar">

            <div
                class="st-tabs"
                aria-label="Lọc trạng thái nhân viên"
            >

                @foreach($statusTabs as $statusTab)

                    @php
                        $isActive =
                            $activeStatus === $statusTab['value'];

                        $tabQuery = $statusTab['value'] === null
                            ? []
                            : ['status' => $statusTab['value']];
                    @endphp

                    <a
                        href="{{ route('admin.users.index', $tabQuery) }}"
                        class="st-tab {{ $isActive ? 'is-active' : '' }}"
                        @if($isActive)
                            aria-current="page"
                        @endif
                    >
                        <i class="fa-solid {{ $statusTab['icon'] }}"></i>

                        {{ $statusTab['label'] }}
                    </a>

                @endforeach

            </div>

            <div class="st-search">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    class="st-search-input"
                    id="staffSearch"
                    placeholder="Tìm trên trang hiện tại..."
                    aria-label="Tìm kiếm nhân viên trên trang hiện tại"
                >

            </div>

        </div>

        <!-- ==================== BẢNG NHÂN VIÊN ==================== -->

        <div class="st-table-scroll">

            <table class="st-table">

                <thead>
                    <tr>
                        <th>Mã người dùng</th>
                        <th>Tên đăng nhập</th>
                        <th>Họ và tên</th>
                        <th>Số điện thoại</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                        <th class="st-center">Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($users as $user)

                        @php
                            $userCode = 'U' . str_pad(
                                (string) $user->id_user,
                                3,
                                '0',
                                STR_PAD_LEFT
                            );

                            $username = \Illuminate\Support\Str::before(
                                $user->email ?? '',
                                '@'
                            );

                            $userName = mb_strtoupper(
                                $user->name ?? 'Nhân viên',
                                'UTF-8'
                            );

                            $role = (int) $user->role;

                            $isAdmin = $role === 1;

                            $isStaff = $role === 2;

                            $isActive = (bool) $user->status;

                            $avatarLetter = mb_substr(
                                $userName,
                                0,
                                1,
                                'UTF-8'
                            );

                            $roleLabel = match($role) {
                                1 => 'Admin',
                                2 => 'Staff',
                                default => 'Không xác định',
                            };
                        @endphp

                        <tr
                            class="st-table-row"
                            data-code="{{ $userCode }}"
                            data-username="{{ $username }}"
                            data-name="{{ $userName }}"
                            data-phone="{{ $user->phone }}"
                            data-email="{{ $user->email }}"
                            data-role="{{ $roleLabel }}"
                        >

                            <!-- MÃ NGƯỜI DÙNG -->

                            <td>

                                <strong class="st-code">
                                    {{ $userCode }}
                                </strong>

                            </td>

                            <!-- TÊN ĐĂNG NHẬP -->

                            <td>

                                <span
                                    class="st-username"
                                    title="{{ $username }}"
                                >
                                    {{ $username ?: '—' }}
                                </span>

                            </td>

                            <!-- HỌ VÀ TÊN -->

                            <td>
                                    <strong class="st-name">
                                        {{ mb_strtoupper($user->name, 'UTF-8') }}
                                    </strong>
                            </td>

                            <!-- SỐ ĐIỆN THOẠI -->

                            <td>

                                <span class="st-contact">

                                    {{ $user->phone ?: '—' }}

                                </span>

                            </td>

                            <!-- EMAIL -->

                            <td>

                                <div
                                    class="st-email"
                                    title="{{ $user->email }}"
                                >
                                    <span>
                                        {{ $user->email ?: '—' }}
                                    </span>

                                </div>

                            </td>

                            <!-- VAI TRÒ -->

                            <td>

                                @if($isAdmin)

                                    <span class="st-role st-role-admin">
                                        Admin

                                    </span>

                                @elseif($isStaff)

                                    <span class="st-role st-role-staff">
                                        Staff

                                    </span>

                                @else

                                    <span class="st-role st-role-unknown">
                                        Không xác định
                                    </span>

                                @endif

                            </td>

                            <!-- TRẠNG THÁI -->

                            <td>

                                <span class="st-status {{ $isActive ? 'st-status-active' : 'st-status-inactive' }}">

                                    {{ $isActive ? 'Hoạt động' : 'Đã khóa' }}

                                </span>

                            </td>

                            <!-- NGÀY TẠO -->

                            <td>

                                <span class="st-date">

                                    {{ $user->created_at?->format('d/m/Y') ?? '—' }}

                                </span>

                            </td>

                            <!-- THAO TÁC -->

                            <td>
                                @php
                                    $currentUserId = session('user_id') ?? auth()->id();

                                    $isCurrentUser = $currentUserId !== null
                                        && (int) $currentUserId === (int) $user->id_user;
                                @endphp

                                <div class="st-actions">

                                    @if(in_array((int) $user->role, [1, 2], true))

                                        <!-- SỬA THÔNG TIN -->

                                        <a
                                            href="{{ route('admin.users.edit', $user->id_user) }}"
                                            class="st-action-button st-action-edit"
                                            title="Chỉnh sửa thông tin"
                                        >
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <!-- KHÓA / MỞ KHÓA -->

                                        @if(!$isCurrentUser)

                                            <form
                                                action="{{ route('admin.users.toggle-status', $user->id_user) }}"
                                                method="POST"
                                                class="st-action-form"
                                                data-name="{{ $userName }}"
                                                data-code="{{ $userCode }}"
                                                data-action="{{ $isActive ? 'lock' : 'unlock' }}"
                                            >
                                                @csrf

                                                <button
                                                    type="submit"
                                                    class="st-action-button {{ $isActive ? 'st-action-lock' : 'st-action-unlock' }}"
                                                >
                                                    <i class="fa-solid {{ $isActive ? 'fa-lock' : 'fa-lock-open' }}"></i>
                                                </button>

                                            </form>

                                        @else

                                            <span
                                                class="st-admin-protected"
                                                title="Tài khoản đang đăng nhập"
                                            >
                                                <i class="fa-solid fa-shield-halved"></i>
                                                Bạn
                                            </span>

                                        @endif

                                    @else

                                        <span>—</span>

                                    @endif

                                </div>
                            </td>
                        </tr>

                    @empty

                        <tr>

                            <td colspan="9" class="st-empty">

                                <div class="st-empty-icon">
                                    <i class="fa-solid fa-users"></i>
                                </div>

                                <h3 class="st-empty-title">
                                    Chưa có nhân viên phù hợp
                                </h3>

                                <p class="st-empty-description">
                                    Không có tài khoản phù hợp với trạng thái đã chọn.
                                </p>

                                <a
                                    href="{{ route('admin.users.create') }}"
                                    class="st-add-button"
                                >

                                    <i class="fa-solid fa-plus"></i>
                                    Thêm nhân viên

                                </a>

                            </td>

                        </tr>

                    @endforelse

                    <!-- KHÔNG CÓ KẾT QUẢ TÌM KIẾM -->

                    <tr id="staffSearchEmpty" hidden>

                        <td colspan="9" class="st-empty">

                            <div class="st-empty-icon">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </div>

                            <h3 class="st-empty-title">
                                Không tìm thấy nhân viên
                            </h3>

                            <p class="st-empty-description">
                                Vui lòng thử tìm kiếm bằng từ khóa khác.
                            </p>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

        <!-- ==================== PHÂN TRANG ==================== -->

        <div class="st-pagination">

            <span
                class="st-pagination-info"
                id="staffPaginationInfo"
            >

                @if($users->count() > 0)

                    Hiển thị

                    <strong>
                        {{ $users->firstItem() }}
                        -
                        {{ $users->lastItem() }}
                    </strong>

                    trong tổng số

                    <strong>
                        {{ $users->total() }}
                    </strong>

                    tài khoản

                @else

                    Không có tài khoản trên trang này

                @endif

            </span>

            <div class="admin-pagination">

                {{ $users->withQueryString()->links('admin.pagination') }}

            </div>

        </div>

    </section>

    <!-- ==================== POPUP XÁC NHẬN ==================== -->

    <dialog
        class="st-modal"
        id="staffConfirmModal"
        aria-labelledby="staffModalTitle"
        aria-describedby="staffModalDescription"
    >

        <!-- NÚT ĐÓNG -->

        <button
            type="button"
            class="st-modal-close"
            id="staffModalClose"
            aria-label="Đóng hộp thoại"
        >

            <i class="fa-solid fa-xmark"></i>

        </button>

        <!-- ICON -->

        <div
            class="st-modal-icon st-modal-icon-lock"
            id="staffModalIcon"
        >

            <i class="fa-solid fa-lock"></i>

        </div>

        <!-- TIÊU ĐỀ -->

        <h2
            class="st-modal-title"
            id="staffModalTitle"
        >
            Xác nhận khóa tài khoản
        </h2>

        <!-- NỘI DUNG -->

        <p
            class="st-modal-description"
            id="staffModalDescription"
        >
            Bạn có chắc chắn muốn thực hiện thao tác này không?
        </p>

        <!-- THÔNG TIN NHÂN VIÊN -->

        <div class="st-modal-user">

            <strong
                class="st-modal-name"
                id="staffModalName"
            ></strong>

            <span
                class="st-modal-code"
                id="staffModalCode"
            ></span>

        </div>

        <!-- CẢNH BÁO -->

        <div
            class="st-modal-warning st-warning-lock"
            id="staffModalWarning"
        ></div>

        <!-- NÚT XÁC NHẬN -->

        <div class="st-modal-actions">

            <button
                type="button"
                class="st-modal-button st-modal-cancel"
                id="staffModalCancel"
                autofocus
            >
                Hủy bỏ
            </button>

            <button
                type="button"
                class="st-modal-button st-confirm-lock"
                id="staffModalConfirm"
            >

                <i class="fa-solid fa-lock"></i>

                Xác nhận khóa

            </button>

        </div>

    </dialog>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ==================== TÌM KIẾM NHÂN VIÊN ====================

        const searchInput =
            document.getElementById('staffSearch');

        const staffRows = Array.from(
            document.querySelectorAll('.st-table-row')
        );

        const searchEmpty =
            document.getElementById('staffSearchEmpty');

        const paginationInfo =
            document.getElementById('staffPaginationInfo');

        const originalPaginationText =
            paginationInfo.textContent.trim().replace(/\s+/g, ' ');

        function normalizeText(value) {

            return String(value || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .trim();

        }

        function filterStaff() {

            const keyword =
                normalizeText(searchInput.value);

            let visibleCount = 0;

            staffRows.forEach(function (row) {

                const searchContent = normalizeText([
                    row.dataset.code,
                    row.dataset.username,
                    row.dataset.name,
                    row.dataset.phone,
                    row.dataset.email,
                    row.dataset.role
                ].join(' '));

                const matched =
                    searchContent.includes(keyword);

                row.hidden = !matched;

                if (matched) {
                    visibleCount++;
                }

            });

            searchEmpty.hidden =
                !keyword ||
                staffRows.length === 0 ||
                visibleCount > 0;

            if (keyword) {

                paginationInfo.textContent =
                    'Tìm thấy '
                    + visibleCount
                    + ' tài khoản trên trang hiện tại';

            } else {

                paginationInfo.textContent =
                    originalPaginationText;

            }

        }

        searchInput.addEventListener(
            'input',
            filterStaff
        );

        // ==================== KHAI BÁO POPUP ====================

        const modal =
            document.getElementById('staffConfirmModal');

        const modalTitle =
            document.getElementById('staffModalTitle');

        const modalDescription =
            document.getElementById('staffModalDescription');

        const modalIcon =
            document.getElementById('staffModalIcon');

        const modalName =
            document.getElementById('staffModalName');

        const modalCode =
            document.getElementById('staffModalCode');

        const modalWarning =
            document.getElementById('staffModalWarning');

        const closeButton =
            document.getElementById('staffModalClose');

        const cancelButton =
            document.getElementById('staffModalCancel');

        const confirmButton =
            document.getElementById('staffModalConfirm');

        const actionForms = document.querySelectorAll(
            '.st-action-form'
        );

        let selectedForm = null;

        let submitting = false;

        let previousFocus = null;

        // ==================== MỞ POPUP ====================

        function openConfirmModal(form) {

            if (submitting || modal.open) return;

            selectedForm = form;

            previousFocus = document.activeElement;

            const isLock = form.dataset.action === 'lock';

            modalName.textContent =
                form.dataset.name;

            modalCode.textContent =
                'Mã người dùng: ' + form.dataset.code;

            if (isLock) {

                // ==================== KHÓA TÀI KHOẢN ====================

                modalTitle.textContent =
                    'Xác nhận khóa tài khoản';

                modalDescription.textContent =
                    'Bạn có chắc chắn muốn khóa tài khoản nhân viên này không?';

                modalIcon.className =
                    'st-modal-icon st-modal-icon-lock';

                modalIcon.innerHTML =
                    '<i class="fa-solid fa-lock"></i>';

                modalWarning.className =
                    'st-modal-warning st-warning-lock';

                modalWarning.textContent =
                    'Tài khoản nhân viên sẽ được chuyển sang trạng thái đã khóa. Bạn có thể mở khóa lại khi cần thiết.';

                confirmButton.className =
                    'st-modal-button st-confirm-lock';

                confirmButton.innerHTML =
                    '<i class="fa-solid fa-lock"></i> Xác nhận khóa';

            } else {

                // ==================== MỞ KHÓA TÀI KHOẢN ====================

                modalTitle.textContent =
                    'Xác nhận mở khóa tài khoản';

                modalDescription.textContent =
                    'Bạn có chắc chắn muốn mở khóa tài khoản nhân viên này không?';

                modalIcon.className =
                    'st-modal-icon st-modal-icon-unlock';

                modalIcon.innerHTML =
                    '<i class="fa-solid fa-lock-open"></i>';

                modalWarning.className =
                    'st-modal-warning st-warning-unlock';

                modalWarning.textContent =
                    'Tài khoản nhân viên sẽ được chuyển về trạng thái hoạt động.';

                confirmButton.className =
                    'st-modal-button st-confirm-unlock';

                confirmButton.innerHTML =
                    '<i class="fa-solid fa-lock-open"></i> Xác nhận mở khóa';

            }

            confirmButton.disabled = false;

            closeButton.disabled = false;

            cancelButton.disabled = false;

            modal.showModal();

            cancelButton.focus();

        }

        // ==================== ĐÓNG POPUP ====================

        function closeConfirmModal() {

            if (submitting) return;

            if (modal.open) {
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

        // ==================== CHẶN GỬI FORM NGAY ====================

        actionForms.forEach(function (form) {

            form.addEventListener('submit', function (event) {

                event.preventDefault();

                if (submitting) return;

                openConfirmModal(form);

            });

        });

        // ==================== HỦY THAO TÁC ====================

        cancelButton.addEventListener(
            'click',
            closeConfirmModal
        );

        closeButton.addEventListener(
            'click',
            closeConfirmModal
        );

        // Đóng bằng phím ESC
        modal.addEventListener('cancel', function (event) {

            if (submitting) {

                event.preventDefault();

            }

        });

        // Đóng khi bấm bên ngoài popup
        modal.addEventListener('click', function (event) {

            if (event.target !== modal) return;

            const rect = modal.getBoundingClientRect();

            const clickedOutside =
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom;

            if (clickedOutside) {

                closeConfirmModal();

            }

        });

        // ==================== XÁC NHẬN THAO TÁC ====================

        confirmButton.addEventListener('click', function () {

            if (!selectedForm || submitting) return;

            submitting = true;

            confirmButton.disabled = true;

            cancelButton.disabled = true;

            closeButton.disabled = true;

            confirmButton.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

            const actionButton = selectedForm.querySelector(
                'button[type="submit"]'
            );

            if (actionButton) {

                actionButton.disabled = true;

            }

            // Chỉ gửi POST khi Admin đã xác nhận
            HTMLFormElement.prototype.submit.call(
                selectedForm
            );

        });

        // ==================== KHÔI PHỤC KHI QUAY LẠI ====================

        window.addEventListener('pageshow', function (event) {

            if (!event.persisted) return;

            submitting = false;

            selectedForm = null;

            if (modal.open) {

                modal.close();

            }

            actionForms.forEach(function (form) {

                const button = form.querySelector(
                    'button[type="submit"]'
                );

                if (button) {

                    button.disabled = false;

                }

            });

            confirmButton.disabled = false;

            cancelButton.disabled = false;

            closeButton.disabled = false;

        });

    });
</script>

@endsection