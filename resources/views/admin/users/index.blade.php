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
    /* CẤU HÌNH CHUNG */
    .admin-page.st-page {
        --st-primary: #d65c43;
        --st-text: #293548;
        --st-muted: #8490a3;
        --st-border: #e7eaf0;
        display: flex;
        flex-direction: column;
        gap: 20px;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.5;
        color: var(--st-text);
    }
    .st-page *, .st-page *::before, .st-page *::after {
        box-sizing: border-box;
    }
    .st-page input, .st-page button {
        font-family: inherit;
    }
    .st-page [hidden] {
        display: none !important;
    }

    /* TIÊU ĐỀ */
    .st-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        width: 100%;
        padding: 20px 24px;
        margin: 0;
        background: #fff;
        border: 1px solid var(--st-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
    }
    .st-header h1 {
        margin: 0;
        font-size: var(--ff-font-title);
        font-weight: 700;
        line-height: 1.4;
        color: var(--st-text);
    }
    .st-total-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 14px;
        background: #fff1e9;
        color: var(--st-primary);
        border-radius: 8px;
        font-size: var(--ff-font-small);
        font-weight: 600;
        white-space: nowrap;
    }

    /* THÔNG BÁO */
    .st-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 13px 16px;
        border-radius: 8px;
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

    /* KHỐI DANH SÁCH */
    .st-panel {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        margin: 0;
        background: #fff;
        border: 1px solid var(--st-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
        overflow: hidden;
    }
    .st-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 18px 22px;
        border-bottom: 1px solid var(--st-border);
    }
    .st-panel-heading h2 {
        margin: 0;
        color: var(--st-text);
        font-size: var(--ff-font-heading);
        font-weight: 700;
    }

    /* TÌM KIẾM */
    .st-search {
        position: relative;
        width: 260px;
        max-width: 100%;
    }
    .st-search i {
        position: absolute;
        top: 50%;
        left: 13px;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    .st-search-input {
        display: block;
        width: 100%;
        height: 40px;
        padding: 10px 12px 10px 36px;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        background: #fff;
        color: var(--st-text);
        font-size: var(--ff-font-control);
        outline: none;
        transition: .2s;
    }
    .st-search-input::placeholder {
        color: #94a3b8;
    }
    .st-search-input:focus {
        border-color: var(--st-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.1);
    }

    /* BỘ LỌC TRẠNG THÁI */
    .st-tabs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
        padding: 12px 22px;
        border-bottom: 1px solid var(--st-border);
    }
    .st-tab {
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

    /* BẢNG KHÁCH HÀNG */
    .st-table-scroll {
        display: block;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow-x: auto;
    }
    .st-table {
        width: 100%;
        min-width: 880px;
        table-layout: fixed;
        border-collapse: collapse;
        border-spacing: 0;
        font-size: 12px;
        margin: 0;
    }
    .st-table thead {
        background: #f8fafc;
    }
    .st-table th {
        padding: 14px 8px;
        border-bottom: 1px solid var(--st-border);
        color: #64748b;
        font-size: var(--ff-font-table);
        font-weight: 600;
        text-align: left;
        line-height: 1.5;
        white-space: normal;
    }
    .st-table td {
        padding: 14px 8px;
        border-bottom: 1px solid #eef0f4;
        color: var(--st-text);
        font-size: var(--ff-font-table);
        line-height: 1.6;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }
    .st-table tbody tr {
        background: #fff;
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

    /* KÍCH THƯỚC CỘT */
    .st-col-number {
        width: 4%;
    }
    .st-col-code {
        width: 9%;
    }
    .st-col-name {
        width: 17%;
    }
    .st-col-phone {
        width: 11%;
    }
    .st-col-email {
        width: 17%;
    }
    .st-col-address {
        width: 18%;
    }
    .st-col-status {
        width: 10%;
    }
    .st-col-date {
        width: 8%;
    }
    .st-col-action {
        width: 6%;
    }

    /* SỐ THỨ TỰ VÀ MÃ KHÁCH HÀNG */
    .st-row-number {
        color: #8490a3;
        font-size: 12px;
        font-weight: 500;
    }
    .st-code {
        display: block;
        color: var(--st-primary);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* HỌ VÀ TÊN */
    .st-name {
        display: block;
        width: 100%;
        min-width: 0;
        color: var(--st-text);
        font-size: var(--ff-font-table);
        font-weight: 700;
        line-height: 1.5;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    /* SỐ ĐIỆN THOẠI */
    .st-phone {
        display: block;
        color: #465367;
        font-size: var(--ff-font-small);
        white-space: nowrap;
    }

    /* EMAIL */
    .st-email {
        display: block;
        width: 100%;
        min-width: 0;
        font-size: var(--ff-font-small);
        color: #465367;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    /* ĐỊA CHỈ */
    .st-address {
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
    .st-status {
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
    .st-status::before {
        content: '';
        width: 6px;
        height: 6px;
        background: currentColor;
        border-radius: 50%;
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

    /* NGÀY TẠO */
    .st-date {
        display: block;
        color: #64748b;
        font-size: var(--ff-font-table);
        white-space: nowrap;
    }

    /* NÚT KHÓA VÀ MỞ KHÓA */
    .st-action-form {
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        padding: 0;
        width: 100%;
    }
    .st-action-button {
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
    .st-action-lock {
        background: #fff5f5;
        border: 1px solid #fecaca;
        color: #dc2626;
    }
    .st-action-lock:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: #fff;
    }
    .st-action-unlock {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }
    .st-action-unlock:hover {
        background: #15803d;
        border-color: #15803d;
        color: #fff;
    }
    .st-action-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* CỐ ĐỊNH CỘT THAO TÁC */
    .st-table.has-actions th:last-child,
    .st-table.has-actions td:last-child:not([colspan]) {
        position: sticky;
        right: 0;
        text-align: center;
        background: #fff;
        z-index: 2;
    }
    .st-table.has-actions th:last-child {
        background: #f8fafc;
        z-index: 3;
    }
    .st-table.has-actions tbody tr:hover td:last-child:not([colspan]) {
        background: #fffaf7;
    }

    /* DANH SÁCH TRỐNG */
    .st-empty-state {
        padding: 50px 20px !important;
        text-align: center;
    }
    .st-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 65px;
        height: 65px;
        margin: 0 auto 15px;
        background: #fff1e9;
        color: var(--st-primary);
        border-radius: 50%;
        font-size: 25px;
    }
    .st-empty-title {
        margin: 0 0 6px;
        color: var(--st-text);
        font-size: 16px;
        font-weight: 600;
    }
    .st-empty-description {
        margin: 0;
        color: var(--st-muted);
        font-size: 13px;
    }

    /* PHÂN TRANG */
    .st-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 15px 22px;
        background: #fff;
        border-top: 1px solid var(--st-border);
    }
    .st-pagination-info {
        color: var(--st-muted);
        font-size: var(--ff-font-small);
    }
    .st-pagination-info strong {
        color: var(--st-text);
        font-weight: 600;
    }
    .st-pagination .admin-pagination {
        display: flex;
        align-items: center;
        padding: 0;
        margin: 0;
        border: none;
    }
    .st-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .st-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 5px 10px;
        border: 1px solid var(--st-border);
        border-radius: 7px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
        text-decoration: none;
    }
    .st-pagination .page-link:hover {
        background: #fff1e9;
        color: var(--st-primary);
        border-color: #ffdfcc;
    }
    .st-pagination .page-item.active .page-link {
        background: var(--st-primary);
        border-color: var(--st-primary);
        color: #fff;
    }

    /* POPUP XÁC NHẬN */
    .st-modal {
        position: fixed;
        inset: 0;
        width: min(430px, calc(100% - 30px));
        max-height: calc(100vh - 40px);
        margin: auto;
        padding: 28px 26px;
        border: 1px solid var(--st-border);
        border-radius: 16px;
        background: #fff;
        color: var(--st-text);
        text-align: center;
        box-shadow: 0 20px 60px rgba(15,23,42,.2);
        overflow-y: auto;
    }
    .st-modal::backdrop {
        background: rgba(15,23,42,.52);
        backdrop-filter: blur(3px);
    }
    .st-modal[open] {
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
    .st-modal-close {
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
    .st-modal-close:hover {
        background: #f1f5f9;
        color: #475569;
    }
    .st-modal-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        height: 70px;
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
        font-size: var(--ff-font-dialog);
        font-weight: 700;
        line-height: 1.4;
    }
    .st-modal-description {
        margin: 0 0 18px;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }
    .st-modal-customer {
        padding: 15px;
        margin-bottom: 16px;
        background: #f8fafc;
        border: 1px solid var(--st-border);
        border-radius: 9px;
    }
    .st-modal-name {
        display: block;
        color: var(--st-text);
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .st-modal-code {
        display: block;
        margin-top: 5px;
        color: var(--st-muted);
        font-size: 12px;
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
    .st-modal-actions {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 10px;
    }
    .st-modal-button {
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
    .st-modal-cancel {
        background: #fff;
        border-color: #dce1e9;
        color: #64748b;
    }
    .st-modal-cancel:hover {
        background: #f1f5f9;
    }
    .st-confirm-lock {
        background: #dc2626;
        border-color: #dc2626;
        color: #fff;
    }
    .st-confirm-lock:hover:not(:disabled) {
        background: #b91c1c;
    }
    .st-confirm-unlock {
        background: #15803d;
        border-color: #15803d;
        color: #fff;
    }
    .st-confirm-unlock:hover:not(:disabled) {
        background: #166534;
    }
    .st-modal-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* BỐ CỤC DANH SÁCH THEO MẪU */
    .st-page .st-panel-heading h2 { display:flex; align-items:center; gap:10px; }
    .st-page .st-panel-heading h2 i { color:var(--st-primary); }
    .st-page .st-tab { gap:7px; border-color:var(--st-border); background:#fff; }
    .st-page .st-tab.is-active { background:#fff1e9; border-color:#ffdfcc; }
    .st-page .st-table { min-width:680px; table-layout:fixed; }
    .st-page .st-table th { padding:15px 14px; background:#f8f9fc; font-size:var(--ff-font-table); }
    .st-page .st-table td { padding:16px 14px; font-size:var(--ff-font-table); }
    .st-page .st-table tbody tr:nth-child(even) { background:#f8f9fc; }
    .st-page .st-table tbody tr:hover { background:#fffaf7; }
    .st-page .st-table.has-actions th:last-child,
    .st-page .st-table.has-actions td:last-child:not([colspan]) { position:static; background:transparent; }
    .st-page .st-table.has-actions th:last-child { background:#f8f9fc; }
    .st-identity { display:flex; align-items:center; gap:11px; min-width:0; }
    .st-avatar { width:42px; height:42px; flex:0 0 42px; display:grid; place-items:center; border:1px solid #ffdfcc; background:#fff1e9; color:var(--st-primary); border-radius:10px; font-size:17px; }
    .st-identity-text, .st-contact { min-width:0; }
    .st-page .st-name { font-size:var(--ff-font-table); }
    .st-meta { display:block; font-size:var(--ff-font-small); color:var(--st-muted); margin-top:3px; overflow-wrap:anywhere; }
    .st-page .st-email, .st-page .st-phone, .st-page .st-address { font-size:var(--ff-font-small); white-space:normal; overflow-wrap:anywhere; }
    .st-page .st-phone, .st-page .st-address { margin-top:3px; }
    .st-page .st-date { font-size:var(--ff-font-table); color:var(--st-text); white-space:normal; }
    .st-page .st-status { font-size:var(--ff-font-badge); border-radius:7px; white-space:normal; text-align:center; }
    .st-page .st-status::before { display:none; }
    .st-page .st-status-active { border:1px solid #bbf7d0; }
    .st-page .st-status-inactive { border:1px solid #fecaca; }
    .st-page .st-action-button { width:36px; height:36px; }
    .st-action-label { display:none; }
    .st-order-count { font-variant-numeric:tabular-nums; }
    .st-page .st-panel { container-type:inline-size; container-name:staff-panel; }
    /* Màn hình hẹp: giữ bảng ngang, chỉ cuộn trong vùng bảng. */
    @container staff-panel (max-width: 700px) {
        .st-page .st-panel-heading { padding:14px; gap:10px; }
        .st-page .st-search { width:100%; }
        .st-page .st-search-input { height:44px; font-size:var(--ff-font-control); }
        .st-page .st-tabs { padding:10px; gap:6px; }
        .st-page .st-tab { flex:1 1 auto; min-height:40px; padding:8px; font-size:var(--ff-font-control); }
        .st-page .st-pagination { padding:12px; justify-content:center; }
        .st-page .st-pagination-info { width:100%; text-align:center; }
        .st-page .st-pagination .pagination { justify-content:center; }
    }
    .st-page .st-table-scroll {
        width:100%; max-width:100%; min-width:0;
        overflow-x:auto; -webkit-overflow-scrolling:touch;
    }
    .st-page .st-table { display:table; min-width:780px; max-width:none; }
    .st-page .st-table colgroup { display:table-column-group; }
    .st-page .st-table thead { display:table-header-group; }
    .st-page .st-table tbody { display:table-row-group; }
    .st-page .st-table tr { display:table-row; }
    .st-page .st-table th, .st-page .st-table td { display:table-cell; }
    .st-page .st-table th { white-space:nowrap; overflow-wrap:normal; }
    .st-page .st-table td::before { content:none; }
    @media (max-width: 767px) {
        .st-page .st-table { font-size:12px; }
        .st-page .st-table th, .st-page .st-table td { padding:12px 8px; font-size:var(--ff-font-table); }
        .st-page .st-avatar { width:32px; height:32px; flex-basis:32px; font-size:14px; }
        .st-page .st-identity { gap:8px; }
        .st-page .st-name, .st-page .st-date { font-size:var(--ff-font-table); }
        .st-page .st-action-label { display:none; }
        .st-page .st-action-button { width:36px; height:36px; }
    }
    @media (max-width: 767px) {
        .admin-page.st-page { gap:12px; }
        .st-page .st-header { padding:14px; }
        .st-page .st-header h1 { font-size:var(--ff-font-title); }
        .st-page .st-modal { width:calc(100% - 24px); max-height:calc(100dvh - 24px); padding:22px 16px; }
        .st-page .st-modal-close { width:44px; height:44px; }
        .st-page .st-modal-button { min-height:44px; }
    }
    @media (max-width: 360px) {
        .st-page .st-modal-actions { grid-template-columns:1fr; }
    }

    /* Chức năng riêng của nhân viên */
    .st-header-tools { display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
    .st-page .st-add-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:40px; padding:10px 14px; border-radius:8px; background:linear-gradient(100deg,#d65c43,#ed954c); color:#fff; font-size:var(--ff-font-control); font-weight:600; text-decoration:none; white-space:nowrap; }
    .st-page .st-add-button:hover { filter:brightness(.96); color:#fff; }
    .st-role { display:inline-flex; align-items:center; gap:5px; padding:6px 8px; border-radius:7px; font-size:var(--ff-font-badge); font-weight:600; white-space:nowrap; }
    .st-role-admin { background:#f3e8ff; color:#7c3aed; }
    .st-role-staff { background:#edf4ff; color:#2563eb; }
    .st-role-unknown { background:#f1f5f9; color:#64748b; }
    .st-actions { display:flex; align-items:center; justify-content:center; gap:6px; }
    .st-page .st-action-form { width:auto; }
    .st-page .st-action-edit { background:#edf4ff; border:1px solid #dbeafe; color:#2563eb; text-decoration:none; }
    .st-page .st-action-edit:hover { background:#2563eb; color:#fff; }
    .st-admin-protected { display:inline-flex; align-items:center; gap:4px; font-size:var(--ff-font-badge); color:var(--st-muted); white-space:nowrap; }
    .st-page .st-table { min-width:780px; }
    .st-page .st-table th { white-space:nowrap; }
    .st-page .st-empty-state .st-add-button { margin-top:14px; }
    @media (max-width:767px) {
        .st-header-tools { width:100%; justify-content:space-between; }
        .st-page .st-action-button { min-width:36px; }
    }
    /* Đồng bộ khung tiêu đề với trang khách hàng */
    .st-page .st-header { padding: 18px 22px; gap: 12px; }
    .st-page .st-header h1 { font-size: var(--ff-font-title); }
    .st-page .st-header-tools { margin-left: auto; justify-content: flex-end; min-width: 0; }
    .st-page .st-header .st-search { width: 240px; max-width: 100%; min-width: 0; }
    .st-page .st-search-input { font-size: var(--ff-font-control); height: 38px; }
    .st-page .st-total-count, .st-page .st-add-button { font-size: 12px !important; min-height: 38px; padding: 8px 12px; }
    @media (max-width: 767px) {
        .st-page .st-header { padding: 14px; }
        .st-page .st-header h1 { font-size: var(--ff-font-title); }
        .st-page .st-header-tools { width: 100%; margin-left: 0; justify-content: flex-start; }
        .st-page .st-header .st-search { width: 100%; flex: 1 0 100%; }
        .st-page .st-total-count, .st-page .st-add-button { flex: 1 1 auto; }
    }
    /* Giữ icon tìm kiếm nằm trong ô nhập, tránh xung đột layout chung. */
    .st-page .st-header .st-search { position:relative; display:block; margin:0; padding:0; height:38px; border:0; background:transparent; }
    .st-page .st-search .st-search-submit { position:absolute; inset:0 auto 0 0; display:flex; align-items:center; justify-content:center; width:36px; height:100%; min-width:0; min-height:0; margin:0; padding:0; border:0; background:transparent; box-shadow:none; color:#94a3b8; cursor:pointer; z-index:1; }
    .st-page .st-search .st-search-submit i { position:static; transform:none; margin:0; line-height:1; }
    .st-page .st-header .st-search-input { height:100%; margin:0; padding:0 12px 0 36px; min-width:0; }
    .st-page .st-panel[aria-busy="true"] tbody { visibility:hidden; }
    .st-page .st-panel[aria-busy="true"] .st-pagination { pointer-events:none; opacity:.5; }
</style>

<div class="admin-page st-page">

    <!-- ==================== TIÊU ĐỀ ==================== -->

    <div class="st-header admin-page-header">
        <h1>DANH SÁCH NHÂN VIÊN</h1>
        <div class="st-header-tools">
            <form class="st-search" action="{{ route('admin.users.index') }}" method="GET">
                @if($activeStatus !== null)
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif
                <button type="submit" class="st-search-submit" aria-label="Tìm kiếm">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>
                <input type="search" class="st-search-input" id="staffSearch" name="search" maxlength="100"
                       value="{{ $search }}" placeholder="Tìm tên, mã, email, SĐT, vai trò..." aria-label="Tìm kiếm nhân viên">
            </form>
            <span class="st-total-count"><i class="fa-solid fa-users"></i> {{ $users->total() }} tài khoản</span>
            <a href="{{ route('admin.users.create') }}" class="st-add-button"><i class="fa-solid fa-plus"></i> Thêm nhân viên</a>
        </div>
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

        <div class="st-tabs" aria-label="Lọc trạng thái nhân viên">
            @foreach($statusTabs as $statusTab)
                @php
                    $isActive = $activeStatus === $statusTab['value'];
                    $tabQuery = array_filter([
                        'status' => $statusTab['value'],
                        'search' => $search,
                    ], fn ($value) => $value !== null && $value !== '');
                @endphp
                <a href="{{ route('admin.users.index', $tabQuery) }}" class="st-tab {{ $isActive ? 'is-active' : '' }}" @if($isActive) aria-current="page" @endif>
                    <i class="fa-solid {{ $statusTab['icon'] }}" aria-hidden="true"></i> {{ $statusTab['label'] }}
                </a>
            @endforeach
        </div>

        <!-- ==================== BẢNG NHÂN VIÊN ==================== -->

        <div class="st-table-scroll">

            <table role="table" aria-label="Tài khoản nhân viên" class="st-table has-actions">

                <colgroup>
                    <col style="width:27%"><col style="width:25%"><col style="width:11%"><col style="width:14%"><col style="width:12%"><col style="width:11%">
                </colgroup>
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">Nhân viên</th>
                        <th scope="col">Liên hệ</th>
                        <th scope="col">Vai trò</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Ngày đăng ký</th>
                        <th scope="col" class="st-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">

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

                        <tr role="row"
                            class="st-table-row"
                            data-code="{{ $userCode }}"
                            data-username="{{ $username }}"
                            data-name="{{ $userName }}"
                            data-phone="{{ $user->phone }}"
                            data-email="{{ $user->email }}"
                            data-role="{{ $roleLabel }}"
                        >

                            <td role="cell" data-label="Nhân viên">
                                <div class="st-identity">
                                    <span class="st-avatar" aria-hidden="true"><i class="fa-regular fa-user"></i></span>
                                    <div class="st-identity-text">
                                        <strong class="st-name">{{ $userName }}</strong>
                                        <span class="st-meta">{{ $userCode }} · {{ $roleLabel }}</span>
                                        <span class="st-meta" title="Tên đăng nhập">{{ $username ?: '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td role="cell" data-label="Liên hệ">
                                <div class="st-contact">
                                    <span class="st-email">{{ $user->email ?: '—' }}</span>
                                    <span class="st-phone">{{ $user->phone ?: '—' }}</span>
                                </div>
                            </td>

                            <!-- VAI TRÒ -->

                            <td role="cell" data-label="Vai trò">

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

                            <td role="cell" data-label="Trạng thái">

                                <span class="st-status {{ $isActive ? 'st-status-active' : 'st-status-inactive' }}">

                                    <i class="fa-solid {{ $isActive ? 'fa-circle-check' : 'fa-lock' }}" aria-hidden="true"></i> {{ $isActive ? 'Đang hoạt động' : 'Đã khóa' }}

                                </span>

                            </td>

                            <!-- NGÀY TẠO -->

                            <td role="cell" data-label="Ngày đăng ký">

                                <span class="st-date">

                                    {{ $user->created_at?->format('d/m/Y') ?? '—' }}
                                </span>
                                <span class="st-meta">{{ $user->created_at?->format('H:i') ?? '' }}</span>

                            </td>

                            <!-- THAO TÁC -->

                            <td role="cell" data-label="Thao tác" class="st-center">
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
                                            title="Chỉnh sửa thông tin" aria-label="Chỉnh sửa thông tin"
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
                                                    title="{{ $isActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}"
                                                    aria-label="{{ $isActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}"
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
                        <tr role="row" @if($search !== '') id="staffSearchEmpty" @endif>
                            <td role="cell" colspan="6" class="st-empty-state">
                                <div class="st-empty-icon">
                                    <i @class(['fa-solid', 'fa-magnifying-glass' => $search !== '', 'fa-users' => $search === ''])></i>
                                </div>
                                <h3 class="st-empty-title">
                                    {{ $search !== '' ? 'Không tìm thấy nhân viên' : 'Chưa có nhân viên' }}
                                </h3>
                                <p class="st-empty-description">
                                    {{ $search !== '' ? 'Vui lòng thử tìm kiếm bằng từ khóa khác.' : 'Không có tài khoản phù hợp với trạng thái đã chọn.' }}
                                </p>
                                @if($search === '')
                                    <a href="{{ route('admin.users.create') }}" class="st-add-button">
                                        <i class="fa-solid fa-plus"></i> Thêm nhân viên
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse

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

        <div class="st-modal-customer">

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

        // Tìm kiếm trên server trước khi phân trang.
        const searchForm = document.querySelector('.st-page .st-search');
        const searchInput = document.getElementById('staffSearch');
        let timer, requestController, version = 0, composing = false;
        function invalidateSearch() {
            clearTimeout(timer);
            requestController?.abort();
            version++;
        }
        function searchUrl() {
            const url = new URL(searchForm.action, location.href);
            url.search = '';
            for (const [key, value] of new FormData(searchForm)) {
                if (String(value).trim() !== '') url.searchParams.set(key, String(value).trim());
            }
            return url;
        }
        async function loadStaff(url) {
            invalidateSearch();
            const current = version;
            requestController = new AbortController();
            const panel = document.querySelector('.st-page .st-panel');
            panel.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(url, {signal:requestController.signal, credentials:'same-origin', cache:'no-store'});
                if (!response.ok) throw new Error('Search failed');
                const next = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (current !== version) return;
                const newPanel = next.querySelector('.st-page .st-panel');
                const count = next.querySelector('.st-page .st-total-count');
                if (!newPanel || !count) { location.assign(response.url); return; }
                panel.replaceWith(newPanel);
                document.querySelector('.st-page .st-total-count').replaceWith(count);
                history.replaceState(null, '', url);
            } catch (error) {
                if (current === version && error.name !== 'AbortError') location.assign(url);
            } finally {
                if (current === version) document.querySelector('.st-page .st-panel')?.removeAttribute('aria-busy');
            }
        }
        function scheduleSearch() {
            invalidateSearch();
            if (composing || !searchForm.checkValidity()) return;
            document.querySelector('.st-page .st-panel').setAttribute('aria-busy', 'true');
            timer = setTimeout(() => loadStaff(searchUrl()), 350);
        }
        searchInput.addEventListener('compositionstart', () => { composing = true; invalidateSearch(); });
        searchInput.addEventListener('compositionend', () => { composing = false; scheduleSearch(); });
        searchInput.addEventListener('input', scheduleSearch);
        searchForm.addEventListener('submit', event => { event.preventDefault(); if (!composing && searchForm.reportValidity()) loadStaff(searchUrl()); });
        document.addEventListener('click', event => {
            const link = event.target.closest('.st-page .st-tab, .st-page .st-pagination a[href]');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const url = new URL(link.href);
            const keyword = searchInput.value.trim();
            if (link.matches('.st-tab') || (url.searchParams.get('search') || '') !== keyword) url.searchParams.delete('page');
            if (keyword) url.searchParams.set('search', keyword); else url.searchParams.delete('search');
            invalidateSearch();
            location.assign(url);
        });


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

        const actionForms = () => document.querySelectorAll(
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

        document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!form.matches('.st-page .st-action-form')) return;

                event.preventDefault();

                if (submitting) return;

                if (typeof modal.showModal !== 'function') {
                    const action = form.dataset.action === 'lock' ? 'khóa' : 'mở khóa';
                    if (window.confirm('Bạn có chắc chắn muốn ' + action + ' tài khoản này không?')) {
                        submitting = true;
                        HTMLFormElement.prototype.submit.call(form);
                    }
                    return;
                }
                openConfirmModal(form);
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

            actionForms().forEach(function (form) {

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