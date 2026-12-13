@extends('layouts.app')

@section('content')
@php
    $title = 'Quản lý khách hàng';
    $isAdmin = (int) session('user_role', 0) === 1;
    // Đếm tất cả đơn hàng của khách trên trang hiện tại bằng một truy vấn.
    $orderCounts = \Illuminate\Support\Facades\DB::table('orders')
        ->whereIn('id_user', $customers->getCollection()->pluck('id_user')->all())
        ->selectRaw('id_user, COUNT(*) as total_orders')
        ->groupBy('id_user')
        ->pluck('total_orders', 'id_user');
    $statusTabs = [
        ['value' => null, 'label' => 'Tất cả', 'icon' => ''],
        ['value' => 'active', 'label' => 'Đang hoạt động', 'icon' => ''],
        ['value' => 'inactive', 'label' => 'Đã khóa', 'icon' => ''],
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
        font-size: var(--ff-font-title);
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
        font-size: var(--ff-font-heading);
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
        font-size: var(--ff-font-control);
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
        font-size: var(--ff-font-control);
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
        font-size: var(--ff-font-table);
        font-weight: 600;
        text-align: left;
        line-height: 1.5;
        white-space: normal;
    }
    .cus-table td {
        padding: 14px 8px;
        border-bottom: 1px solid #eef0f4;
        color: var(--cus-text);
        font-size: var(--ff-font-table);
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
        font-size: var(--ff-font-table);
        font-weight: 700;
        line-height: 1.5;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    /* SỐ ĐIỆN THOẠI */
    .cus-phone {
        display: block;
        color: #465367;
        font-size: var(--ff-font-small);
        white-space: nowrap;
    }

    /* EMAIL */
    .cus-email {
        display: block;
        width: 100%;
        min-width: 0;
        font-size: var(--ff-font-small);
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
        font-size: var(--ff-font-small);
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
        font-size: var(--ff-font-badge);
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
        font-size: var(--ff-font-table);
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
        font-size: var(--ff-font-control);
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
    .cus-table.has-actions th:last-child,
    .cus-table.has-actions td:last-child:not([colspan]) {
        position: sticky;
        right: 0;
        text-align: center;
        background: #fff;
        z-index: 2;
    }
    .cus-table.has-actions th:last-child {
        background: #f8fafc;
        z-index: 3;
    }
    .cus-table.has-actions tbody tr:hover td:last-child:not([colspan]) {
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
        font-size: var(--ff-font-small);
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
        font-size: var(--ff-font-dialog);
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
        font-size: var(--ff-font-control);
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

    /* BỐ CỤC DANH SÁCH THEO MẪU */
    .cus-page .cus-panel-heading h2 { display:flex; align-items:center; gap:10px; }
    .cus-page .cus-panel-heading h2 i { color:var(--cus-primary); }
    .cus-page .cus-tab { gap:7px; border-color:var(--cus-border); background:#fff; }
    .cus-page .cus-tab.is-active { background:#fff1e9; border-color:#ffdfcc; }
    .cus-page .cus-table { min-width:680px; table-layout:fixed; }
    .cus-page .cus-table th { padding:15px 14px; background:#f8f9fc; font-size:var(--ff-font-table); }
    .cus-page .cus-table td { padding:16px 14px; font-size:var(--ff-font-table); }
    .cus-page .cus-table tbody tr:nth-child(even) { background:#f8f9fc; }
    .cus-page .cus-table tbody tr:hover { background:#fffaf7; }
    .cus-page .cus-table.has-actions th:last-child,
    .cus-page .cus-table.has-actions td:last-child:not([colspan]) { position:static; background:transparent; }
    .cus-page .cus-table.has-actions th:last-child { background:#f8f9fc; }
    .cus-identity { display:flex; align-items:center; gap:11px; min-width:0; }
    .cus-avatar { width:42px; height:42px; flex:0 0 42px; display:grid; place-items:center; border:1px solid #ffdfcc; background:#fff1e9; color:var(--cus-primary); border-radius:10px; font-size:17px; }
    .cus-identity-text, .cus-contact { min-width:0; }
    .cus-page .cus-name { font-size:var(--ff-font-table); }
    .cus-meta { display:block; font-size:var(--ff-font-small); color:var(--cus-muted); margin-top:3px; overflow-wrap:anywhere; }
    .cus-page .cus-email, .cus-page .cus-phone, .cus-page .cus-address { font-size:var(--ff-font-small); white-space:normal; overflow-wrap:anywhere; }
    .cus-page .cus-phone, .cus-page .cus-address { margin-top:3px; }
    .cus-page .cus-date { font-size:var(--ff-font-table); color:var(--cus-text); white-space:normal; }
    .cus-page .cus-status { font-size:var(--ff-font-badge); border-radius:7px; white-space:normal; text-align:center; }
    .cus-page .cus-status::before { display:none; }
    .cus-page .cus-status-active { border:1px solid #bbf7d0; }
    .cus-page .cus-status-inactive { border:1px solid #fecaca; }
    .cus-page .cus-action-button { width:36px; height:36px; }
    .cus-action-label { display:none; }
    .cus-order-count { font-variant-numeric:tabular-nums; }
    .cus-page .cus-panel { container-type:inline-size; container-name:customer-panel; }
    /* Màn hình hẹp: giữ bảng ngang, chỉ cuộn trong vùng bảng. */
    @container customer-panel (max-width: 700px) {
        .cus-page .cus-panel-heading { padding:14px; gap:10px; }
        .cus-page .cus-search { width:100%; }
        .cus-page .cus-search-input { height:44px; font-size:var(--ff-font-control); }
        .cus-page .cus-tabs { padding:10px; gap:6px; }
        .cus-page .cus-tab { flex:1 1 auto; min-height:40px; padding:8px; font-size:var(--ff-font-control); }
        .cus-page .cus-pagination { padding:12px; justify-content:center; }
        .cus-page .cus-pagination-info { width:100%; text-align:center; }
        .cus-page .cus-pagination .pagination { justify-content:center; }
    }
    .cus-page .cus-table-scroll {
        width:100%; max-width:100%; min-width:0;
        overflow-x:auto; -webkit-overflow-scrolling:touch;
    }
    .cus-page .cus-table { display:table; min-width:780px; max-width:none; }
    .cus-page .cus-table colgroup { display:table-column-group; }
    .cus-page .cus-table thead { display:table-header-group; }
    .cus-page .cus-table tbody { display:table-row-group; }
    .cus-page .cus-table tr { display:table-row; }
    .cus-page .cus-table th, .cus-page .cus-table td { display:table-cell; }
    .cus-page .cus-table th { white-space:nowrap; overflow-wrap:normal; }
    .cus-page .cus-table td::before { content:none; }
    @media (max-width: 767px) {
        .cus-page .cus-table { font-size:12px; }
        .cus-page .cus-table th, .cus-page .cus-table td { padding:12px 8px; font-size:var(--ff-font-table); }
        .cus-page .cus-avatar { width:32px; height:32px; flex-basis:32px; font-size:14px; }
        .cus-page .cus-identity { gap:8px; }
        .cus-page .cus-name, .cus-page .cus-date { font-size:var(--ff-font-table); }
        .cus-page .cus-action-label { display:none; }
        .cus-page .cus-action-button { width:36px; height:36px; }
    }
    @media (max-width: 767px) {
        .admin-page.cus-page { gap:12px; }
        .cus-page .cus-header { padding:14px; }
        .cus-page .cus-header h1 { font-size:var(--ff-font-title); }
        .cus-page .cus-modal { width:calc(100% - 24px); max-height:calc(100dvh - 24px); padding:22px 16px; }
        .cus-page .cus-modal-close { width:44px; height:44px; }
        .cus-page .cus-modal-button { min-height:44px; }
    }
    @media (max-width: 360px) {
        .cus-page .cus-modal-actions { grid-template-columns:1fr; }
    }
    /* Tiêu đề và tìm kiếm cùng một khung */
    .cus-page .cus-header h1 { font-size:var(--ff-font-title); }
    .cus-page .cus-header-tools {
        display:flex; align-items:center; justify-content:flex-end;
        flex-wrap:wrap; gap:10px; min-width:0; max-width:100%;
    }
    .cus-page .cus-header-tools .cus-search { width:260px; max-width:100%; }
    .cus-page .cus-header-tools .cus-search-input { height:38px; font-size:var(--ff-font-control); }
    .cus-page .cus-header-tools .cus-total-count { font-size:12px; }
    @media (max-width: 767px) {
        .cus-page .cus-header h1 { font-size:var(--ff-font-title); }
        .cus-page .cus-header-tools { width:100%; justify-content:flex-start; }
        .cus-page .cus-header-tools .cus-search { flex:1 1 100%; width:100%; }
        .cus-page .cus-header-tools .cus-search-input { height:40px; font-size:var(--ff-font-control); }
    }
    .cus-page .cus-panel[aria-busy="true"] .cus-table tbody { opacity: .45; pointer-events: none; }
    /* Căn chỉnh riêng ô tìm kiếm, không phụ thuộc CSS nút tìm kiếm dùng chung. */
    .cus-page .cus-header-tools { align-items: center; }
    .cus-page .cus-header-tools .cus-search {
        position: relative;
        display: block;
        margin: 0;
        padding: 0;
        min-width: 0;
        height: 38px;
        border: 0;
        background: transparent;
    }
    .cus-page .cus-search .cus-search-submit {
        position: absolute;
        inset: 0 auto 0 0;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 100%;
        min-width: 0;
        min-height: 0;
        margin: 0;
        padding: 0;
        border: 0;
        border-radius: 8px;
        background: transparent;
        box-shadow: none;
        color: #94a3b8;
        cursor: pointer;
        z-index: 1;
    }
    .cus-page .cus-search .cus-search-submit i {
        position: static;
        transform: none;
        margin: 0;
        font-size: 13px;
        line-height: 1;
    }
    .cus-page .cus-header-tools .cus-search-input {
        display: block;
        width: 100%;
        min-width: 0;
        height: 100%;
        margin: 0;
        padding: 0 12px 0 36px;
        line-height: normal;
    }
    .cus-page .cus-header-tools .cus-total-count { min-height: 38px; padding: 0 14px; }
    @media (max-width: 767px) {
        .cus-page .cus-header-tools .cus-search { height: 40px; flex: 1 1 100%; }
    }
</style>

<div class="admin-page cus-page">
    <!-- TIÊU ĐỀ -->
    <div class="cus-header admin-page-header">
        <h1>DANH SÁCH KHÁCH HÀNG</h1>
        <div class="cus-header-tools">
            <div class="cus-total-count">
                <i class="fa-solid fa-users"></i>
                {{ $customers->total() }} khách hàng
            </div>
            <form class="cus-search" action="{{ route('admin.customers.index') }}" method="GET">
                @if($activeStatus !== null)
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif
                <button type="submit" class="cus-search-submit" aria-label="Tìm kiếm">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>
                <input type="search" class="cus-search-input" id="customerSearch" name="search" maxlength="100"
                       value="{{ $search }}" placeholder="Tìm tên, mã, email, SĐT, địa chỉ..." aria-label="Tìm kiếm khách hàng">
            </form>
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
        <!-- BỘ LỌC -->
        <div class="cus-tabs" aria-label="Lọc trạng thái khách hàng">
            @foreach($statusTabs as $statusTab)
                @php
                    $isActive = $activeStatus === $statusTab['value'];
                    $tabQuery = array_filter([
                        'status' => $statusTab['value'],
                        'search' => $search,
                    ], fn ($value) => $value !== null && $value !== '');
                @endphp
                <a href="{{ route('admin.customers.index', $tabQuery) }}"
                   class="cus-tab {{ $isActive ? 'is-active' : '' }}"
                   @if($isActive) aria-current="page" @endif>
                    <i class="fa-solid {{ $statusTab['icon'] }}" aria-hidden="true"></i> {{ $statusTab['label'] }}
                </a>
            @endforeach
        </div>

        <!-- BẢNG KHÁCH HÀNG -->
        <div class="cus-table-scroll">
            <table role="table" aria-label="Khách hàng" class="cus-table {{ $isAdmin ? 'has-actions' : '' }}">
                <colgroup>
                    <col style="width:24%">
                    <col style="width:27%">
                    <col style="width:16%">
                    <col style="width:9%">
                    <col style="width:{{ $isAdmin ? '15%' : '24%' }}">
                    @if($isAdmin)<col style="width:9%">@endif
                </colgroup>
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">Khách hàng</th>
                        <th scope="col">Liên hệ</th>
                        <th scope="col">Ngày đăng ký</th>
                        <th scope="col" class="cus-center">Số đơn</th>
                        <th scope="col">Trạng thái</th>
                        @if($isAdmin)<th scope="col" class="cus-center">Thao tác</th>@endif
                    </tr>
                </thead>
                <tbody role="rowgroup" id="customerTableBody">
                    @forelse($customers as $customer)
                        @php
                            $customerCode = 'KH'.str_pad((string) $customer->id_user, 3, '0', STR_PAD_LEFT);
                            $customerName = mb_strtoupper($customer->name ?? 'Khách hàng', 'UTF-8');
                            $isCustomerActive = (bool) $customer->status;
                        @endphp
                        <tr role="row" class="cus-table-row"
                            data-code="{{ $customerCode }}"
                            data-name="{{ $customerName }}"
                            data-phone="{{ $customer->phone }}"
                            data-email="{{ $customer->email }}"
                            data-address="{{ $customer->address }}">

                            <td role="cell" data-label="Khách hàng" class="cus-identity-cell">
                                <div class="cus-identity">
                                    <span class="cus-avatar" aria-hidden="true"><i class="fa-regular fa-user"></i></span>
                                    <div class="cus-identity-text">
                                        <strong class="cus-name">{{ $customerName }}</strong>
                                        <span class="cus-meta">{{ $customerCode }} · Khách hàng</span>
                                    </div>
                                </div>
                            </td>
                            <td role="cell" data-label="Liên hệ" class="cus-contact-cell">
                                <div class="cus-contact">
                                    <span class="cus-email">{{ $customer->email ?: '—' }}</span>
                                    <span class="cus-phone">{{ $customer->phone ?: '—' }}</span>
                                    @if($customer->address)
                                        <span class="cus-address"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $customer->address }}</span>
                                    @endif
                                </div>
                            </td>
                            <td role="cell" data-label="Ngày đăng ký">
                                <div>
                                    <span class="cus-date">{{ $customer->created_at?->format('d/m/Y') ?? '—' }}</span>
                                    <span class="cus-meta">{{ $customer->created_at?->format('H:i') ?? '' }}</span>
                                </div>
                            </td>
                            <td role="cell" data-label="Số đơn" class="cus-center">
                                <strong class="cus-order-count">{{ (int) ($orderCounts[$customer->id_user] ?? 0) }}</strong>
                            </td>
                            <td role="cell" data-label="Trạng thái">
                                <span class="cus-status {{ $isCustomerActive ? 'cus-status-active' : 'cus-status-inactive' }}">
                                    <i class="fa-solid {{ $isCustomerActive ? 'fa-circle-check' : 'fa-lock' }}" aria-hidden="true"></i>
                                    {{ $isCustomerActive ? 'Đang hoạt động' : 'Đã khóa' }}
                                </span>
                            </td>
                            @if ($isAdmin)
                                <td role="cell" data-label="Thao tác" class="admin-table-actions cus-center">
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
                                            <span class="cus-action-label">{{ $isCustomerActive ? 'Khóa tài khoản' : 'Mở khóa' }}</span>
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr role="row" @if($search !== '') id="customerSearchEmpty" @endif>
                            <td role="cell" colspan="{{ $isAdmin ? 6 : 5 }}" class="cus-empty-state">
                                <div class="cus-empty-icon">
                                    <i @class(['fa-solid', 'fa-magnifying-glass' => $search !== '', 'fa-users' => $search === ''])></i>
                                </div>
                                <h3 class="cus-empty-title">
                                    {{ $search !== '' ? 'Không tìm thấy khách hàng' : 'Chưa có khách hàng' }}
                                </h3>
                                <p class="cus-empty-description">
                                    {{ $search !== '' ? 'Vui lòng thử tìm kiếm bằng từ khóa khác.' : 'Không có khách hàng phù hợp với trạng thái đã chọn.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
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
                    tài khoản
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

        // Tìm kiếm toàn bộ dữ liệu qua Controller, không lọc riêng trang hiện tại.
        const searchForm = document.querySelector('.cus-page .cus-search');
        const searchInput = document.getElementById('customerSearch');
        let timer, controller, version = 0, composing = false;
        function searchUrl() {
            const url = new URL(searchForm.action, location.href);
            for (const [key, value] of new FormData(searchForm)) {
                if (String(value).trim()) url.searchParams.set(key, String(value).trim());
            }
            return url;
        }
        async function loadCustomers(url, push = true) {
            clearTimeout(timer);
            if (controller) controller.abort();
            controller = new AbortController();
            const current = ++version;
            const panel = document.querySelector('.cus-page .cus-panel');
            panel.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(url, {signal: controller.signal, credentials: 'same-origin', cache: 'no-store'});
                if (!response.ok) throw new Error('Search failed');
                const next = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (current !== version) return;
                const newPanel = next.querySelector('.cus-page .cus-panel');
                const count = next.querySelector('.cus-page .cus-total-count');
                if (!newPanel || !count) { location.assign(response.url); return; }
                panel.replaceWith(newPanel);
                document.querySelector('.cus-page .cus-total-count').replaceWith(count);
                if (push) history.replaceState(null, '', url);
            } catch (error) {
                if (error.name !== 'AbortError' && current === version) location.assign(url);
            } finally {
                if (current === version) document.querySelector('.cus-page .cus-panel')?.removeAttribute('aria-busy');
            }
        }
        function scheduleSearch() {
            clearTimeout(timer);
            if (controller) controller.abort();
            version++;
            document.querySelector('.cus-page .cus-panel')?.setAttribute('aria-busy', 'true');
            if (!composing && searchForm.checkValidity()) timer = setTimeout(() => loadCustomers(searchUrl()), 350);
        }
        searchInput.addEventListener('compositionstart', () => { composing = true; clearTimeout(timer); if (controller) controller.abort(); version++; });
        searchInput.addEventListener('compositionend', () => { composing = false; scheduleSearch(); });
        searchInput.addEventListener('input', scheduleSearch);
        searchForm.addEventListener('submit', event => { event.preventDefault(); if (!composing) loadCustomers(searchUrl()); });
        // Giữ từ khóa mới nhất khi chọn trạng thái, kể cả đang chờ debounce.
        document.addEventListener('click', event => {
            const link = event.target.closest('.cus-page .cus-tab, .cus-page .cus-pagination a[href]');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const url = new URL(link.href);
            if (link.matches('.cus-tab') || (url.searchParams.get('search') || '') !== searchInput.value.trim()) url.searchParams.delete('page');
            if (searchInput.value.trim()) url.searchParams.set('search', searchInput.value.trim());
            else url.searchParams.delete('search');
            location.assign(url);
        });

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
        const actionForms = () => document.querySelectorAll('.cus-action-form');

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
        document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!form.matches('.cus-page .cus-action-form')) return;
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

            actionForms().forEach(function (form) {
                const button = form.querySelector('button[type="submit"]');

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