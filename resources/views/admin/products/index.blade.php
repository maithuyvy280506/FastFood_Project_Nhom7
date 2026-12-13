@extends('layouts.app')

@section('content')
@php
    $title = 'Quản lý món ăn';
@endphp

<style>
    /* CẤU HÌNH CHUNG */
    .pm-page {
        --pm-primary: #d65c43;
        --pm-text: #293548;
        --pm-muted: #8490a3;
        --pm-border: #e7eaf0;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
        color: var(--pm-text);
    }
    .pm-page *, .pm-page *::before, .pm-page *::after {
        box-sizing: border-box;
    }
    .pm-page input, .pm-page select, .pm-page button {
        font-family: inherit;
    }
    .pm-page [hidden] {
        display: none !important;
    }

    /* TIÊU ĐỀ */
    .pm-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 22px 24px;
        margin: 22px 0;
        background: #fff;
        border: 1px solid var(--pm-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
    }
    .pm-header h1 {
        margin: 0;
        font-size: var(--ff-font-title);
        font-weight: 700;
        color: var(--pm-text);
    }
    .pm-add-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 10px 18px;
        background: linear-gradient(100deg,#d65c43,#ed954c);
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: var(--ff-font-control);
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: .2s;
    }
    .pm-add-button:hover {
        color: #fff;
        text-decoration: none;
        filter: brightness(.95);
    }

    /* THÔNG BÁO */
    .pm-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        margin-bottom: 18px;
        border-radius: 8px;
        font-size: 13px;
    }
    .pm-alert-success {
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        color: #15803d;
    }
    .pm-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }

    /* KHỐI DANH SÁCH */
    .pm-panel {
        width: 100%;
        min-width: 0;
        max-width: 100%;
        background: #fff;
        border: 1px solid var(--pm-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
        overflow: hidden;
    }
    .pm-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 20px 24px;
        border-bottom: 1px solid var(--pm-border);
    }
    .pm-panel-heading h2 {
        margin: 0;
        font-size: var(--ff-font-heading);
        font-weight: 700;
    }
    .pm-total-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 7px;
        background: #fff1e9;
        color: var(--pm-primary);
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* BỘ LỌC */
    .pm-filter-form {
        display: grid;
        grid-template-columns: minmax(180px,1.5fr) minmax(140px,1fr) minmax(140px,1fr) auto;
        align-items: end;
        gap: 15px;
        padding: 20px 24px;
        margin: 0;
        border-bottom: 1px solid var(--pm-border);
    }
    .pm-field {
        min-width: 0;
    }
    .pm-label {
        display: block;
        margin-bottom: 7px;
        color: #465367;
        font-size: var(--ff-font-text);
        font-weight: 600;
    }
    .pm-input {
        display: block;
        width: 100%;
        min-width: 0;
        height: 43px;
        padding: 10px 13px;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        background: #fff;
        color: var(--pm-text);
        font-size: var(--ff-font-control);
        outline: none;
        transition: .2s;
    }
    .pm-input:focus {
        border-color: var(--pm-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.1);
    }
    .pm-input::placeholder {
        color: #94a3b8;
    }
    .pm-search-wrap {
        position: relative;
    }
    .pm-search-wrap i {
        position: absolute;
        top: 15px;
        left: 13px;
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    .pm-search-wrap input {
        padding-left: 36px;
    }
    .pm-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .pm-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 43px;
        padding: 10px 15px;
        border-radius: 8px;
        font-size: var(--ff-font-control);
        font-weight: 600;
        white-space: nowrap;
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }
    .pm-button-primary {
        background: #d65c43;
        border: 1px solid #d65c43;
        color: #fff;
    }
    .pm-button-primary:hover {
        background: #bd4933;
        color: #fff;
    }
    .pm-button-secondary {
        background: #fff;
        border: 1px solid #dce1e9;
        color: #64748b;
    }
    .pm-button-secondary:hover {
        background: #f1f5f9;
        color: #293548;
        text-decoration: none;
    }

    /* BẢNG MÓN ĂN */
    .pm-table-scroll {
        display: block;
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }
    .pm-table {
        width: 100%;
        min-width: 730px;
        border-collapse: collapse;
        font-size: 13px;
    }
    .pm-table thead {
        background: #f8fafc;
    }
    .pm-table th {
        padding: 15px 18px;
        border-bottom: 1px solid var(--pm-border);
        color: #64748b;
        font-size: var(--ff-font-table);
        font-weight: 600;
        text-align: left;
        white-space: nowrap;
    }
    .pm-table td {
        padding: 15px 18px;
        border-bottom: 1px solid #eef0f4;
        vertical-align: middle;
        color: var(--pm-text);
    }
    .pm-table tbody tr:hover {
        background: #fffaf7;
    }
    .pm-table tbody tr:last-child td {
        border-bottom: none;
    }
    .pm-center {
        text-align: center !important;
    }

    /* HÌNH ẢNH VÀ TÊN MÓN */
    .pm-product {
        display: flex;
        align-items: center;
        gap: 13px;
        min-width: 190px;
    }
    .pm-product-image-wrap {
        position: relative;
        width: 65px;
        height: 65px;
        border-radius: 9px;
        border: 1px solid #eef0f4;
        background: #f8fafc;
        overflow: hidden;
        flex-shrink: 0;
    }
    .pm-product-image {
        position: relative;
        z-index: 1;
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        background: #fff;
    }
    .pm-image-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #cbd5e1;
        font-size: 23px;
    }
    .pm-product-info {
        flex: 1;
        min-width: 0;
    }
    .pm-product-name {
        display: block;
        color: var(--pm-text);
        font-size: var(--ff-font-table);
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }
    .pm-product-code {
        display: block;
        margin-top: 5px;
        color: var(--pm-muted);
        font-size: 11px;
    }

    /* DANH MỤC, GIÁ BÁN VÀ TRẠNG THÁI */
    .pm-category {
        display: inline-flex;
        padding: 5px 10px;
        background: #f1f5f9;
        color: #64748b;
        border-radius: 6px;
        font-size: var(--ff-font-small);
        font-weight: 500;
    }
    .pm-price {
        color: var(--pm-primary);
        font-size: var(--ff-font-table);
        font-weight: 700;
        white-space: nowrap;
    }
    .pm-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: var(--ff-font-badge);
        font-weight: 600;
        white-space: nowrap;
    }
    .pm-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }
    .pm-status-active {
        background: #e9f9ef;
        color: #15803d;
    }
    .pm-status-inactive {
        background: #feecec;
        color: #dc2626;
    }

    /* NÚT THAO TÁC */
    .pm-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .pm-action-form {
        margin: 0;
    }
    .pm-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        border: 1px solid transparent;
        border-radius: 7px;
        font-size: var(--ff-font-control);
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }
    .pm-action-edit {
        background: #edf4ff;
        border-color: #dbeafe;
        color: #2563eb;
    }
    .pm-action-edit:hover {
        background: #2563eb;
        color: #fff;
    }
    .pm-action-inactive {
        background: #fff5dc;
        border-color: #fde68a;
        color: #b45309;
    }
    .pm-action-inactive:hover {
        background: #d97706;
        color: #fff;
    }
    .pm-action-active {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #15803d;
    }
    .pm-action-active:hover {
        background: #15803d;
        color: #fff;
    }
    .pm-action-delete {
        background: #fff5f5;
        border-color: #fecaca;
        color: #dc2626;
    }
    .pm-action-delete:hover {
        background: #dc2626;
        color: #fff;
    }
    .pm-action-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* CỐ ĐỊNH CỘT THAO TÁC */
    .pm-table th:last-child,
    .pm-table td:last-child:not([colspan]) {
        position: sticky;
        right: 0;
        background: #fff;
        box-shadow: -3px 0 8px rgba(0,0,0,.025);
    }
    .pm-table th:last-child {
        z-index: 3;
        background: #f8fafc;
    }
    .pm-table td:last-child:not([colspan]) {
        z-index: 2;
    }
    .pm-table tbody tr:hover td:last-child:not([colspan]) {
        background: #fffaf7;
    }

    /* DANH SÁCH TRỐNG */
    .pm-empty {
        padding: 60px 20px !important;
        text-align: center;
    }
    .pm-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 65px;
        height: 65px;
        margin: 0 auto 15px;
        border-radius: 50%;
        background: #fff1e9;
        color: var(--pm-primary);
        font-size: 26px;
    }
    .pm-empty h3 {
        margin: 0 0 6px;
        font-size: 16px;
        font-weight: 600;
    }
    .pm-empty p {
        margin: 0;
        font-size: 13px;
        color: var(--pm-muted);
    }
    .pm-empty-actions {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 20px;
    }

    /* PHÂN TRANG */
    .pm-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 19px 24px;
        border-top: 1px solid var(--pm-border);
    }
    .pm-pagination-info {
        color: var(--pm-muted);
        font-size: var(--ff-font-small);
    }
    .pm-pagination-info strong {
        color: var(--pm-text);
    }
    .pm-pagination .admin-pagination {
        padding: 0;
        margin: 0;
        border: none;
    }

    /* POPUP XÁC NHẬN */
    .pm-modal {
        position: fixed;
        inset: 0;
        width: min(440px,calc(100% - 30px));
        max-height: calc(100vh - 40px);
        margin: auto;
        padding: 30px 27px 25px;
        border: 1px solid #e7eaf0;
        border-radius: 16px;
        background: #fff;
        color: var(--pm-text);
        box-shadow: 0 20px 60px rgba(15,23,42,.2);
        text-align: center;
        overflow-y: auto;
    }
    .pm-modal::backdrop {
        background: rgba(15,23,42,.52);
        backdrop-filter: blur(3px);
    }
    .pm-modal-close {
        position: absolute;
        top: 13px;
        right: 13px;
        width: 30px;
        height: 30px;
        border: none;
        border-radius: 7px;
        background: transparent;
        color: #94a3b8;
        cursor: pointer;
        font-size: 16px;
    }
    .pm-modal-close:hover {
        background: #f1f5f9;
        color: #475569;
    }
    .pm-modal-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 70px;
        height: 70px;
        margin: 0 auto 18px;
        border-radius: 50%;
        font-size: 27px;
    }
    .pm-modal-icon-delete {
        background: #feecec;
        color: #dc2626;
    }
    .pm-modal-icon-inactive {
        background: #fff5dc;
        color: #d97706;
    }
    .pm-modal-icon-active {
        background: #e9f9ef;
        color: #15803d;
    }
    .pm-modal-title {
        margin: 0 0 10px;
        font-size: var(--ff-font-dialog);
        font-weight: 700;
    }
    .pm-modal-description {
        margin: 0 0 18px;
        font-size: var(--ff-font-small);
        line-height: 1.7;
        color: #64748b;
    }
    .pm-modal-product {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 14px;
        margin-bottom: 17px;
        background: #f8fafc;
        border: 1px solid var(--pm-border);
        border-radius: 10px;
        text-align: left;
    }
    .pm-modal-image {
        width: 65px;
        height: 65px;
        object-fit: cover;
        border-radius: 8px;
        background: #eef0f4;
        flex-shrink: 0;
    }
    .pm-modal-product-info {
        flex: 1;
        min-width: 0;
    }
    .pm-modal-product-name {
        display: block;
        font-size: 14px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .pm-modal-product-code {
        display: block;
        margin-top: 4px;
        color: var(--pm-muted);
        font-size: 12px;
    }
    .pm-modal-product-price {
        display: block;
        margin-top: 3px;
        color: var(--pm-primary);
        font-size: 13px;
        font-weight: 700;
    }
    .pm-modal-warning {
        padding: 12px 14px;
        margin-bottom: 22px;
        border-radius: 8px;
        font-size: 12px;
        line-height: 1.7;
    }
    .pm-warning-delete {
        background: #fff5f5;
        color: #b91c1c;
    }
    .pm-warning-inactive {
        background: #fffbeb;
        color: #b45309;
    }
    .pm-warning-active {
        background: #f0fdf4;
        color: #15803d;
    }
    .pm-modal-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    .pm-modal-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 43px;
        padding: 10px 13px;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: var(--ff-font-control);
        font-weight: 600;
        cursor: pointer;
    }
    .pm-modal-cancel {
        background: #fff;
        border-color: #dce1e9;
        color: #64748b;
    }
    .pm-modal-cancel:hover {
        background: #f1f5f9;
    }
    .pm-confirm-delete {
        background: #dc2626;
        color: #fff;
    }
    .pm-confirm-inactive {
        background: #d97706;
        color: #fff;
    }
    .pm-confirm-active {
        background: #15803d;
        color: #fff;
    }
    .pm-modal-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* RESPONSIVE */
    @media (max-width: 1200px) {
        .pm-filter-form {
            grid-template-columns: repeat(3,minmax(0,1fr));
        }
        .pm-filter-actions {
            grid-column: 1 / -1;
            justify-content: flex-end;
        }
        .pm-table th, .pm-table td {
            padding: 13px 12px;
        }
    }
    @container admin-content (max-width: 760px) {
        .pm-header, .pm-panel-heading {
            padding: 17px;
        }
        .pm-header h1 {
            font-size: var(--ff-font-title);
        }
        .pm-filter-form {
            grid-template-columns: repeat(2,minmax(0,1fr));
            padding: 17px;
        }
        .pm-field-search {
            grid-column: 1 / -1;
        }
        .pm-product-image-wrap {
            width: 54px;
            height: 54px;
        }
        .pm-pagination {
            padding: 16px;
        }
    }
    @container admin-content (max-width: 480px) {
        .pm-filter-form {
            grid-template-columns: 1fr;
        }
        .pm-filter-actions .pm-button {
            flex: 1;
        }
        .pm-add-button {
            width: 100%;
        }
        .pm-pagination {
            justify-content: center;
        }
        .pm-modal {
            padding: 25px 20px;
        }
    }
    /* Đồng bộ trang khách hàng: bảng ngang trên mọi kích thước. */
    .admin-page.pm-page { display:flex; flex-direction:column; gap:20px; line-height:1.5; }
    .pm-page .pm-header { margin:0; padding:20px 24px; gap:12px; }
    .pm-page .pm-alert { margin:0; padding:13px 16px; }
    .pm-page .pm-panel { container:product-panel / inline-size; }
    .pm-page .pm-panel-heading { padding:18px 22px; }
    .pm-page .pm-panel-heading h2 { display:flex; align-items:center; gap:10px; }
    .pm-page .pm-panel-heading h2 i { color:var(--pm-primary); }
    .pm-page .pm-total-count { padding:10px 14px; border-radius:8px; font-size:13px; }
    .pm-page .pm-filter-form { padding:14px 22px; gap:12px; grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) minmax(0,1fr) auto; }
    .pm-page .pm-filter-actions { grid-column:auto; }
    .pm-page .pm-table-scroll { width:100%; max-width:100%; min-width:0; overflow-x:auto; -webkit-overflow-scrolling:touch; }
    .pm-page .pm-table { display:table; width:100%; min-width:800px; max-width:none; table-layout:fixed; }
    .pm-page .pm-table colgroup { display:table-column-group; }
    .pm-page .pm-table thead { display:table-header-group; }
    .pm-page .pm-table tbody { display:table-row-group; }
    .pm-page .pm-table tr { display:table-row; }
    .pm-page .pm-table th, .pm-page .pm-table td { display:table-cell; padding:15px 14px; font-size:var(--ff-font-table); vertical-align:middle; }
    .pm-page .pm-table th { white-space:nowrap; background:#f8f9fc; }
    .pm-page .pm-table td { overflow-wrap:anywhere; }
    .pm-page .pm-table td::before { content:none; }
    .pm-page .pm-table tbody tr:nth-child(even) { background:#f8f9fc; }
    .pm-page .pm-table tbody tr:hover { background:#fffaf7; }
    .pm-page .pm-table th:last-child, .pm-page .pm-table td:last-child:not([colspan]) { position:static; box-shadow:none; background:transparent; }
    .pm-page .pm-table th:last-child { background:#f8f9fc; }
    .pm-page .pm-table tbody tr:hover td:last-child:not([colspan]) { background:transparent; }
    .pm-page .pm-product { min-width:0; gap:11px; }
    .pm-page .pm-product-image-wrap { width:54px; height:54px; }
    .pm-page .pm-product-code { margin-top:3px; font-size:12px; }
    .pm-page .pm-category { white-space:normal; overflow-wrap:anywhere; }
    .pm-page .pm-price { font-size:var(--ff-font-table); }
    .pm-page .pm-status { border-radius:7px; padding:6px 8px; }
    .pm-page .pm-status::before { display:none; }
    .pm-page .pm-status-active { border:1px solid #bbf7d0; }
    .pm-page .pm-status-inactive { border:1px solid #fecaca; }
    .pm-page .pm-actions { gap:5px; flex-wrap:nowrap; }
    .pm-page .pm-action-button { width:34px; height:34px; flex-shrink:0; }
    .pm-page .pm-pagination { padding:15px 22px; gap:12px; }
    .pm-page .pm-pagination .pagination { display:flex; flex-wrap:wrap; gap:5px; list-style:none; padding:0; margin:0; }
    .pm-page .pm-pagination .page-link { display:inline-flex; align-items:center; justify-content:center; min-width:32px; height:32px; padding:5px 10px; border:1px solid var(--pm-border); border-radius:7px; background:#fff; color:#64748b; font-size:12px; text-decoration:none; }
    .pm-page .pm-pagination .page-item.active .page-link { background:var(--pm-primary); border-color:var(--pm-primary); color:#fff; }
    @container product-panel (max-width: 850px) {
        .pm-page .pm-filter-form { grid-template-columns:repeat(2,minmax(0,1fr)); padding:14px; }
        .pm-page .pm-field-search, .pm-page .pm-filter-actions { grid-column:1 / -1; }
        .pm-page .pm-filter-actions .pm-button { flex:1; }
    }
    @media (max-width:767px) {
        .admin-page.pm-page { gap:12px; }
        .pm-page .pm-header, .pm-page .pm-panel-heading { padding:14px; }
        .pm-page .pm-header h1 { font-size:var(--ff-font-title); }
        .pm-page .pm-filter-form { grid-template-columns:repeat(2,minmax(0,1fr)); padding:12px; gap:10px; }
        .pm-page .pm-field-search, .pm-page .pm-filter-actions { grid-column:1 / -1; }
        .pm-page .pm-input { font-size:var(--ff-font-control); height:44px; }
        .pm-page .pm-filter-actions .pm-button { flex:1; }
        .pm-page .pm-table th, .pm-page .pm-table td { padding:12px 8px; font-size:var(--ff-font-table); }
        .pm-page .pm-product-image-wrap { width:42px; height:42px; }
        .pm-page .pm-product { gap:8px; }
        .pm-page .pm-product-name { font-size:var(--ff-font-table); }
        .pm-page .pm-pagination { justify-content:center; padding:12px; }
        .pm-page .pm-pagination-info { width:100%; text-align:center; }
        .pm-page .pm-pagination .pagination { justify-content:center; }
        .pm-page .pm-modal { width:calc(100% - 24px); max-height:calc(100dvh - 24px); padding:22px 16px; }
        .pm-page .pm-modal-button { min-height:44px; }
    }
    @media (max-width:360px) {
        .pm-page .pm-filter-form { grid-template-columns:1fr; }
        .pm-page .pm-modal-actions { grid-template-columns:1fr; }
    }

    /* Gộp tiêu đề, bộ lọc và bảng; giữ nguyên nghiệp vụ */
    .admin-page.pm-page { gap: 10px; font-size: 12px; line-height: 1.45; -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }
    .admin-page.pm-page .pm-compact-heading { padding: 10px 14px; gap: 8px; }
    .admin-page.pm-page .pm-compact-heading h1 { margin: 0; font-size: var(--ff-font-title); line-height: 1.4; color: var(--pm-text); font-weight: 700; }
    .admin-page.pm-page .pm-heading-tools { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }
    .admin-page.pm-page .pm-total-count { padding: 5px 8px; font-size: 11px !important; }
    .admin-page.pm-page .pm-add-button { width: auto; min-height: 34px; padding: 6px 10px; font-size: var(--ff-font-control); }
    .admin-page.pm-page .pm-filter-form { padding: 9px 14px; gap: 8px; }
    .admin-page.pm-page .pm-label { margin-bottom: 3px; font-size: var(--ff-font-text); }
    .admin-page.pm-page .pm-input { height: 34px; min-height: max(34px, var(--ff-touch-size)); padding: 5px 9px; font-size: var(--ff-font-control); line-height: 1.4; }
    .admin-page.pm-page .pm-search-wrap input { padding-left: 29px; }
    .admin-page.pm-page .pm-search-wrap i { top: 50%; left: 10px; transform: translateY(-50%); font-size: 11px; }
    .admin-page.pm-page .pm-button { min-height: max(34px, var(--ff-touch-size)); padding: 5px 9px; font-size: var(--ff-font-control); }
    .admin-page.pm-page .pm-table th, .admin-page.pm-page .pm-table td { font-size: var(--ff-font-table); padding: 9px 8px; }
    .admin-page.pm-page .pm-product-name, .admin-page.pm-page .pm-price { font-size: var(--ff-font-table); }
    .admin-page.pm-page .pm-category { font-size: var(--ff-font-small); }
    .admin-page.pm-page .pm-product-code, .admin-page.pm-page .pm-status { font-size: var(--ff-font-badge); }
    .admin-page.pm-page .pm-status { padding: 4px 6px; }
    .admin-page.pm-page .pm-pagination { padding: 10px 14px; }
    .admin-page.pm-page .pm-modal-title { font-size: var(--ff-font-dialog); }
    .admin-page.pm-page .pm-modal-product-name, .admin-page.pm-page .pm-modal-product-price { font-size: var(--ff-font-text); }
    @container product-panel (max-width: 850px) {
        .admin-page.pm-page .pm-filter-form { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .admin-page.pm-page .pm-field-search, .admin-page.pm-page .pm-filter-actions { grid-column: 1 / -1; }
        .admin-page.pm-page .pm-filter-actions { justify-content: flex-end; }
        .admin-page.pm-page .pm-filter-actions .pm-button { flex: 0 1 auto; }
    }
    @media (max-width: 767px) {
        .admin-page.pm-page .pm-compact-heading { padding: 9px 10px; }
        .admin-page.pm-page .pm-compact-heading h1 { font-size: var(--ff-font-title); }
        .admin-page.pm-page .pm-filter-form { padding: 8px 10px; gap: 6px; }
        .admin-page.pm-page .pm-filter-actions .pm-button { flex: 0 1 auto; }
    }
    .pm-page #pmSearchMessage { margin: 0; padding: 8px 14px; color: var(--pm-muted); font-size: var(--ff-font-small, 12px); }
    .admin-page.pm-page .pm-filter-actions .pm-button { flex: 0 0 auto; min-width: 64px; }
    .admin-page.pm-page .pm-filter-actions { justify-content: flex-end; }
</style>

<div class="admin-page pm-page">
    @include('admin.partials.food-management-tabs', ['activeTab' => 'products'])

    <!-- THÔNG BÁO -->
    @if(session('success'))
        <div class="pm-alert pm-alert-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="pm-alert pm-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="pm-alert pm-alert-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <section class="pm-panel">
        <div class="pm-panel-heading pm-compact-heading">
            <h1>QUẢN LÝ MÓN ĂN</h1>
            <div class="pm-heading-tools">
            <span class="pm-total-count">
                <i class="fa-solid fa-utensils"></i>
                {{ $products->total() }} món ăn
            </span>
        @if ((int) session('user_role', 0) === 1)
            <a href="{{ route('admin.products.create') }}" class="pm-add-button">
                <i class="fa-solid fa-plus"></i> Thêm món ăn
            </a>
        @endif
            </div>
        </div>

        <!-- BỘ LỌC -->
        <form action="{{ route('admin.products.index') }}" method="GET" class="pm-filter-form" id="pmFilterForm">
            <div class="pm-field pm-field-search">
                <label class="pm-label" for="pmSearch">Tìm món ăn</label>
                <div class="pm-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="search" id="pmSearch" class="pm-input" value="{{ request('search') }}" placeholder="Nhập tên hoặc mã món ăn..." maxlength="100">
                </div>
            </div>
            <div class="pm-field">
                <label class="pm-label" for="pmCategory">Danh mục</label>
                <select name="category" id="pmCategory" class="pm-input">
                    <option value="">Tất cả danh mục</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id_category }}" @selected((string) request('category') === (string) $category->id_category)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="pm-field">
                <label class="pm-label" for="pmStatus">Trạng thái</label>
                <select name="status" id="pmStatus" class="pm-input">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" @selected(request('status') === '1')>Còn hàng</option>
                    <option value="0" @selected(request('status') === '0')>Hết hàng</option>
                </select>
            </div>
            <div class="pm-filter-actions">
                <button type="submit" class="pm-button pm-button-primary">
                    Lọc
                </button>

            </div>
        </form>

        <p id="pmSearchMessage" role="status" aria-live="polite" hidden></p>
        <!-- BẢNG MÓN ĂN -->
        <div class="pm-table-scroll">
            <table role="table" aria-label="Danh sách món ăn" class="pm-table">
                <colgroup>
                    <col style="width:34%">
                    <col style="width:19%">
                    <col style="width:14%">
                    <col style="width:16%">
                    <col style="width:17%">
                </colgroup>
                <thead role="rowgroup">
                    <tr role="row">
                        <th role="columnheader" scope="col">Món ăn</th>
                        <th role="columnheader" scope="col">Danh mục</th>
                        <th role="columnheader" scope="col">Giá bán</th>
                        <th role="columnheader" scope="col">Trạng thái</th>
                        <th role="columnheader" scope="col" class="pm-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @forelse($products as $product)
                        @php
                            $productCode = 'MA'.str_pad((string) $product->id_product, 3, '0', STR_PAD_LEFT);
                            $isActive = (bool) $product->is_active;
                            $productPrice = number_format($product->price, 0, ',', '.').'đ';
                            $productImage = $product->imageUrl();
                        @endphp
                        <tr role="row">
                            <td role="cell" data-label="Món ăn" class="pm-product-cell">
                                <div class="pm-product">
                                    <div class="pm-product-image-wrap">
                                        <span class="pm-image-placeholder">
                                            <i class="fa-solid fa-utensils"></i>
                                        </span>
                                        @if($productImage)
                                            <img src="{{ $productImage }}" alt="{{ $product->name }}" class="pm-product-image" loading="lazy" onerror="this.hidden=true;">
                                        @endif
                                    </div>
                                    <div class="pm-product-info">
                                        <strong class="pm-product-name">{{ $product->name }}</strong>
                                        <small class="pm-product-code">Mã món: {{ $productCode }}</small>
                                    </div>
                                </div>
                            </td>
                            <td role="cell" data-label="Danh mục">
                                <span class="pm-category">{{ $product->category_name ?? 'Chưa phân loại' }}</span>
                            </td>
                            <td role="cell" data-label="Giá bán">
                                <strong class="pm-price">{{ $productPrice }}</strong>
                            </td>
                            <td role="cell" data-label="Trạng thái">
                                <span class="pm-status {{ $isActive ? 'pm-status-active' : 'pm-status-inactive' }}">
                                    <i class="fa-solid {{ $isActive ? 'fa-circle-check' : 'fa-circle-xmark' }}" aria-hidden="true"></i>
                                    {{ $isActive ? 'Còn hàng' : 'Hết hàng' }}
                                </span>
                            </td>
                            <td role="cell" data-label="Thao tác" class="pm-actions-cell">
                                <div class="pm-actions">
                                    @if ((int) session('user_role', 0) === 1)
                                        <!-- SỬA -->
                                        <a href="{{ route('admin.products.edit', $product) }}" class="pm-action-button pm-action-edit" title="Chỉnh sửa món ăn" aria-label="Chỉnh sửa {{ $product->name }}">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    @endif

                                    <!-- CẬP NHẬT TRẠNG THÁI -->
                                    <form action="{{ route('admin.products.update-status', $product) }}" method="POST" class="pm-action-form pm-confirm-form"
                                          data-action="{{ $isActive ? 'inactive' : 'active' }}"
                                          data-name="{{ $product->name }}"
                                          data-code="{{ $productCode }}"
                                          data-price="{{ $productPrice }}"
                                          data-image="{{ $productImage }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $isActive ? 0 : 1 }}">
                                        <button type="submit" class="pm-action-button {{ $isActive ? 'pm-action-inactive' : 'pm-action-active' }}"
                                                title="{{ $isActive ? 'Chuyển sang hết hàng' : 'Mở bán lại' }}"
                                                aria-label="{{ $isActive ? 'Chuyển sang hết hàng' : 'Mở bán lại' }}">
                                            <i class="fa-solid {{ $isActive ? 'fa-box-open' : 'fa-circle-check' }}"></i>
                                        </button>
                                    </form>

                                    @if ((int) session('user_role', 0) === 1)
                                        <!-- XÓA -->
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="pm-action-form pm-confirm-form"
                                              data-action="delete"
                                              data-name="{{ $product->name }}"
                                              data-code="{{ $productCode }}"
                                              data-price="{{ $productPrice }}"
                                              data-image="{{ $productImage }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="pm-action-button pm-action-delete" title="Xóa món ăn" aria-label="Xóa {{ $product->name }}">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr role="row">
                            <td role="cell" colspan="5" class="pm-empty">
                                <div class="pm-empty-icon">
                                    <i class="fa-solid fa-utensils"></i>
                                </div>
                                <h3>Không tìm thấy món ăn</h3>
                                <p>Chưa có món ăn phù hợp với điều kiện tìm kiếm.</p>
                                <div class="pm-empty-actions">
                                    @if ((int) session('user_role', 0) === 1)
                                        <a href="{{ route('admin.products.create') }}" class="pm-add-button">
                                            <i class="fa-solid fa-plus"></i> Thêm món ăn
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- PHÂN TRANG -->
        <div class="pm-pagination">
            <div class="pm-pagination-info">
                @if($products->count() > 0)
                    Hiển thị <strong>{{ $products->firstItem() }} - {{ $products->lastItem() }}</strong>
                    trong tổng số <strong>{{ $products->total() }}</strong> món ăn
                @else
                    Không có món ăn trên trang này
                @endif
            </div>
            <div class="admin-pagination">
                {{ $products->withQueryString()->links('admin.pagination') }}
            </div>
        </div>
    </section>

    <!-- POPUP XÁC NHẬN -->
    <dialog class="pm-modal" id="pmConfirmModal" aria-labelledby="pmModalTitle" aria-describedby="pmModalDescription">
        <button type="button" class="pm-modal-close" id="pmModalClose" aria-label="Đóng">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div class="pm-modal-icon" id="pmModalIcon"></div>
        <h2 class="pm-modal-title" id="pmModalTitle">Xác nhận thao tác</h2>
        <p class="pm-modal-description" id="pmModalDescription"></p>
        <div class="pm-modal-product">
            <img class="pm-modal-image" id="pmModalImage" alt="Ảnh món ăn" hidden>
            <div class="pm-modal-product-info">
                <strong class="pm-modal-product-name" id="pmModalName"></strong>
                <small class="pm-modal-product-code" id="pmModalCode"></small>
                <strong class="pm-modal-product-price" id="pmModalPrice"></strong>
            </div>
        </div>
        <div class="pm-modal-warning" id="pmModalWarning"></div>
        <div class="pm-modal-actions">
            <button type="button" class="pm-modal-button pm-modal-cancel" id="pmModalCancel" autofocus>
                Hủy bỏ
            </button>
            <button type="button" class="pm-modal-button pm-confirm-delete" id="pmModalConfirm">
                Xác nhận
            </button>
        </div>
    </dialog>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('pmConfirmModal');
        const modalTitle = document.getElementById('pmModalTitle');
        const modalDescription = document.getElementById('pmModalDescription');
        const modalIcon = document.getElementById('pmModalIcon');
        const modalImage = document.getElementById('pmModalImage');
        const modalName = document.getElementById('pmModalName');
        const modalCode = document.getElementById('pmModalCode');
        const modalPrice = document.getElementById('pmModalPrice');
        const modalWarning = document.getElementById('pmModalWarning');
        const closeButton = document.getElementById('pmModalClose');
        const cancelButton = document.getElementById('pmModalCancel');
        const confirmButton = document.getElementById('pmModalConfirm');
        const filterForm = document.getElementById('pmFilterForm');
        const searchInput = document.getElementById('pmSearch');
        const message = document.getElementById('pmSearchMessage');
        let timer, controller;
        let revision = 0, composing = false;

        let selectedForm = null;
        let previousFocus = null;
        let submitting = false;

        // CẤU HÌNH POPUP
        const actionSettings = {
            delete: {
                title: 'Xác nhận xóa món ăn',
                description: 'Bạn có chắc chắn muốn xóa món ăn này không?',
                icon: 'fa-trash-can',
                warning: 'Món ăn có thể bị xóa khỏi thực đơn. Nếu món đã phát sinh đơn hàng, hệ thống có thể từ chối xóa để bảo toàn dữ liệu.',
                button: 'Xác nhận xóa'
            },
            inactive: {
                title: 'Xác nhận hết hàng',
                description: 'Bạn có muốn chuyển món ăn này sang trạng thái hết hàng không?',
                icon: 'fa-box-open',
                warning: 'Món ăn sẽ được chuyển sang trạng thái hết hàng. Bạn có thể mở bán lại khi cần thiết.',
                button: 'Xác nhận'
            },
            active: {
                title: 'Xác nhận còn hàng',
                description: 'Bạn có muốn mở bán lại món ăn này không?',
                icon: 'fa-circle-check',
                warning: 'Món ăn sẽ được chuyển về trạng thái còn hàng.',
                button: 'Mở bán lại'
            }
        };

        // XỬ LÝ ẢNH POPUP
        modalImage.addEventListener('error', function () {
            modalImage.hidden = true;
        });

        modalImage.addEventListener('load', function () {
            modalImage.hidden = false;
        });

        // MỞ POPUP
        function openConfirmModal(form) {
            if (submitting || modal.open) return;

            const action = form.dataset.action;
            const settings = actionSettings[action];

            if (!settings) return;

            selectedForm = form;
            previousFocus = document.activeElement;

            modalName.textContent = form.dataset.name || 'Món ăn';
            modalCode.textContent = 'Mã món: ' + form.dataset.code;
            modalPrice.textContent = form.dataset.price;

            const imageUrl = form.dataset.image;
            modalImage.hidden = true;

            if (imageUrl) {
                modalImage.src = imageUrl;
                if (modalImage.complete && modalImage.naturalWidth > 0) {
                    modalImage.hidden = false;
                }
            } else {
                modalImage.removeAttribute('src');
            }

            modalTitle.textContent = settings.title;
            modalDescription.textContent = settings.description;
            modalIcon.className = 'pm-modal-icon pm-modal-icon-' + action;
            modalIcon.innerHTML = '<i class="fa-solid ' + settings.icon + '"></i>';
            modalWarning.className = 'pm-modal-warning pm-warning-' + action;
            modalWarning.textContent = settings.warning;
            confirmButton.className = 'pm-modal-button pm-confirm-' + action;
            confirmButton.innerHTML = '<i class="fa-solid ' + settings.icon + '"></i> ' + settings.button;

            confirmButton.disabled = false;
            cancelButton.disabled = false;
            closeButton.disabled = false;

            modal.showModal();
            cancelButton.focus();
        }

        // ĐÓNG POPUP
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

        // CHẶN FORM GỬI NGAY
        document.querySelector('.pm-panel').addEventListener('submit', function (event) {
            const form = event.target;
            if (!form.matches('.pm-confirm-form')) return;
            event.preventDefault();
            if (submitting) return;
            cancelSearch();
            if (typeof modal.showModal !== 'function') {
                const settings = actionSettings[form.dataset.action];
                if (settings && window.confirm(settings.description + '\n\n' + form.dataset.name)) {
                    submitting = true;
                    HTMLFormElement.prototype.submit.call(form);
                }
                return;
            }
            openConfirmModal(form);
        });

        function cancelSearch() {
            clearTimeout(timer);
            revision++;
            controller?.abort();
            message.hidden = true;
        }
        function filterUrl() {
            const url = new URL(filterForm.action, location.href);
            url.search = '';
            for (const [key, value] of new FormData(filterForm)) {
                if (String(value).trim() !== '') url.searchParams.set(key, String(value).trim());
            }
            return url;
        }
        async function loadResults(url) {
            cancelSearch();
            if (modal.open || submitting) return;
            const version = revision;
            controller = new AbortController();
            message.textContent = 'Đang tìm kiếm...';
            message.hidden = false;
            try {
                const response = await fetch(url, {
                    signal: controller.signal,
                    credentials: 'same-origin',
                    headers: { Accept: 'text/html' },
                    cache: 'no-store'
                });
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (version !== revision || modal.open || submitting) return;
                const selectors = ['.pm-panel .pm-table-scroll', '.pm-panel .pm-pagination', '.pm-panel .pm-total-count'];
                const replacements = selectors.map(selector => [document.querySelector(selector), doc.querySelector(selector)]);
                if (replacements.some(([oldNode, newNode]) => !oldNode || !newNode)) throw new Error('Invalid response');
                for (const [oldNode, newNode] of replacements) oldNode.replaceWith(newNode);
                history.replaceState(history.state, '', url);
                message.hidden = true;
            } catch (error) {
                if (version !== revision || error.name === 'AbortError') return;
                message.textContent = 'Không thể cập nhật kết quả. Vui lòng nhấn Lọc để thử lại.';
                message.hidden = false;
            }
        }
        function scheduleSearch() {
            cancelSearch();
            if (!composing) timer = setTimeout(() => loadResults(filterUrl()), 350);
        }
        searchInput.addEventListener('compositionstart', () => { composing = true; cancelSearch(); });
        searchInput.addEventListener('compositionend', () => { composing = false; scheduleSearch(); });
        searchInput.addEventListener('input', scheduleSearch);
        filterForm.querySelectorAll('select').forEach(select => select.addEventListener('change', () => loadResults(filterUrl())));
        filterForm.addEventListener('submit', event => {
            event.preventDefault();
            if (!composing) loadResults(filterUrl());
        });
        document.querySelector('.pm-panel').addEventListener('click', event => {
            const link = event.target.closest('.pm-pagination a[href]');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
            const url = new URL(link.href, location.href);
            if (url.origin !== location.origin) return;
            event.preventDefault();
            // Nếu vừa đổi điều kiện, tìm từ trang đầu thay vì dùng link phân trang cũ.
            const target = filterUrl();
            const applied = new URL(location.href);
            const sameFilters = ['search', 'category', 'status'].every(key => (target.searchParams.get(key) || '') === (applied.searchParams.get(key) || ''));
            loadResults(sameFilters ? url : target);
        });

        closeButton.addEventListener('click', closeConfirmModal);
        cancelButton.addEventListener('click', closeConfirmModal);

        modal.addEventListener('cancel', function (event) {
            if (submitting) event.preventDefault();
        });

        modal.addEventListener('click', function (event) {
            if (event.target !== modal) return;
            const rect = modal.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) {
                closeConfirmModal();
            }
        });

        // XÁC NHẬN THAO TÁC
        confirmButton.addEventListener('click', function () {
            if (!selectedForm || submitting) return;

            submitting = true;
            confirmButton.disabled = true;
            cancelButton.disabled = true;
            closeButton.disabled = true;
            confirmButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

            const actionButton = selectedForm.querySelector('button[type="submit"]');
            if (actionButton) actionButton.disabled = true;

            HTMLFormElement.prototype.submit.call(selectedForm);
        });

        // KHÔI PHỤC KHI QUAY LẠI TRANG
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;

            submitting = false;
            selectedForm = null;
            if (modal.open) modal.close();

            document.querySelectorAll('.pm-confirm-form').forEach(function (form) {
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
