@extends('layouts.app')

@section('content')
@php
    $title = 'Quản lý đơn hàng';

    $statusTabs = [
        ['value' => null, 'label' => 'Tất cả', 'icon' => '']
    ];

    foreach ($orderStatusFilters as $filterValue => $modelStatus) {
        $statusTabs[] = [
            'value' => $filterValue,
            'label' => $orderStatusLabels[$modelStatus],
            'icon' => '',
        ];
    }

    $statusTabs = array_values(array_filter($statusTabs, static fn ($tab) => !in_array($tab['value'], [3, 1], true)));
    $statusTabs[] = ['value' => 7, 'label' => 'Chờ hoàn tiền', 'icon' => ''];
    $tabOrder = [0, 4, 5, 6, 2, 7];

    usort($statusTabs, static fn ($a, $b) =>
        ($a['value'] === null ? -1 : array_search($a['value'], $tabOrder, true))
        <=>
        ($b['value'] === null ? -1 : array_search($b['value'], $tabOrder, true))
    );
@endphp

<style>
    /* ==================== CẤU HÌNH CHUNG ==================== */
    .admin-page.od-page {
        --od-primary: #d65c43;
        --od-primary-light: #fff1e9;
        --od-text: #293548;
        --od-muted: #8490a3;
        --od-border: #e7eaf0;
        --od-background: #f8f9fc;
        display: flex;
        flex-direction: column;
        gap: 18px;
        width: 100%;
        min-width: 0;
        max-width: 100%;
        font-family: inherit;
        font-size: 12px;
        line-height: 1.5;
        color: var(--od-text);
        -webkit-text-size-adjust: 100%;
        text-size-adjust: 100%;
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
    .od-page .od-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 18px 22px;
        margin: 0;
        background: #fff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
    }
    .od-header-left {
        flex: 1;
        min-width: 0;
    }
    .od-page .od-header h1 {
        margin: 0;
        font-size: var(--ff-font-title);
        font-weight: 700;
        line-height: 1.4;
        color: var(--od-text);
    }

    /* ==================== BỘ LỌC SẮP XẾP ==================== */
    .od-page .od-sort-form {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }
    .od-page .od-sort-select {
        height: 38px;
        min-width: 155px;
        padding: 8px 12px;
        background: #fff;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        color: var(--od-text);
        font-size: var(--ff-font-control);
        font-weight: 500;
        outline: none;
        cursor: pointer;
        transition: .2s;
    }
    .od-page .od-sort-form {
        flex-wrap: wrap;
        max-width: 100%;
    }
    .od-page .od-sort-form .od-search-input {
        flex: 1 0 240px;
        min-width: 0;
        max-width: 100%;
        cursor: text;
    }
    @media (max-width: 600px) {
        .od-page .od-sort-form .od-search-input {
            flex-basis: 100%;
        }
    }
    .od-page .od-sort-select:focus {
        border-color: var(--od-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.1);
    }
    .od-page .od-filter-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        height: 38px;
        min-height: var(--ff-touch-size);
        padding: 8px 15px;
        border: none;
        border-radius: 8px;
        background: var(--od-primary);
        color: #fff;
        font-size: var(--ff-font-control);
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
        transition: .2s;
    }
    .od-page .od-filter-button:hover {
        background: #bd4933;
    }

    /* ==================== THÔNG BÁO ==================== */
    .od-page .od-alert {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 12px 15px;
        margin: 0;
        border-radius: 8px;
        font-size: 12px !important;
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

    /* ==================== KHỐI DANH SÁCH ==================== */
    .od-page .od-panel {
        width: 100%;
        min-width: 0;
        max-width: 100%;
        background: #fff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
        overflow: hidden;
        container-type: inline-size;
        container-name: order-panel;
    }
    .od-page .od-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 16px 20px;
        border-bottom: 1px solid var(--od-border);
    }
    .od-page .od-panel-heading h2 {
        display: flex;
        align-items: center;
        gap: 9px;
        margin: 0;
        font-size: var(--ff-font-heading);
        font-weight: 700;
        color: var(--od-text);
    }
    .od-panel-heading h2 i {
        color: var(--od-primary);
    }
    .od-page .od-total-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 11px;
        background: var(--od-primary-light);
        color: var(--od-primary);
        border-radius: 8px;
        font-size: 12px !important;
        font-weight: 600;
        white-space: nowrap;
    }

    /* ==================== TAB TRẠNG THÁI ==================== */
    .od-page .od-status-tabs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        padding: 11px 20px;
        border-bottom: 1px solid var(--od-border);
        overflow-x: auto;
        scrollbar-width: thin;
    }
    .od-page .od-status-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        gap: 6px;
        padding: 8px 12px;
        border: 1px solid var(--od-border);
        border-radius: 7px;
        background: #fff;
        color: #64748b;
        font-size: 12px !important;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
        transition: .2s;
    }
    .od-page .od-status-tab:hover {
        background: #fffaf7;
        color: var(--od-primary);
        text-decoration: none;
    }
    .od-page .od-status-tab.is-active {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--od-primary);
        font-weight: 600;
    }

    /* ==================== BẢNG ĐƠN HÀNG ==================== */
    .od-page .od-table-scroll {
        display: block;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }
    .od-page .od-table {
        display: table !important;
        width: 100%;
        min-width: 920px;
        max-width: none;
        margin: 0;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
        font-size: 12px !important;
    }
    .od-page .od-table colgroup {
        display: table-column-group;
    }
    .od-page .od-table thead {
        display: table-header-group !important;
        background: #f8f9fc;
    }
    .od-page .od-table tbody {
        display: table-row-group !important;
    }
    .od-page .od-table tr {
        display: table-row !important;
    }
    .od-page .od-table th,
    .od-page .od-table td {
        display: table-cell !important;
        padding: 12px 10px;
        vertical-align: middle;
        font-size: var(--ff-font-table);
        line-height: 1.5;
    }
    .od-page .od-table th {
        background: #f8f9fc;
        color: #64748b;
        border-bottom: 1px solid var(--od-border);
        font-weight: 700;
        text-align: left;
        white-space: nowrap !important;
    }
    .od-page .od-table td {
        border-bottom: 1px solid #eef0f4;
        color: var(--od-text);
        overflow-wrap: anywhere;
    }
    .od-page .od-table td::before {
        content: none !important;
        display: none !important;
    }
    .od-page .od-table tbody tr {
        background: #fff;
        transition: background .15s;
    }
    .od-page .od-table tbody tr:nth-child(even) {
        background: #f8f9fc;
    }
    .od-page .od-table tbody tr:hover {
        background: #fffaf7;
    }
    .od-page .od-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* ==================== ĐỘ RỘNG CÁC CỘT ==================== */
    .od-page .od-col-order {
        width: 12%;
    }
    .od-page .od-col-customer {
        width: 16%;
    }
    .od-page .od-col-price {
        width: 10%;
    }
    .od-page .od-col-payment {
        width: 19%;
    }
    .od-page .od-col-status {
        width: 15%;
    }
    .od-page .od-col-action {
        width: 28%;
    }
    .od-page .od-table th:nth-child(2),
    .od-page .od-table td:nth-child(2) {
        padding-right: 5px;
    }
    .od-page .od-table th:nth-child(3),
    .od-page .od-table td:nth-child(3) {
        padding-left: 5px;
        text-align: left !important;
    }
    .od-page .od-table th:last-child:not(:only-child),
    .od-page .od-table td:last-child:not(:only-child) {
        text-align: right;
        white-space: nowrap;
    }

    /* ==================== THÔNG TIN ĐƠN HÀNG ==================== */
    .od-page .od-order-code {
        display: inline-block;
        margin-bottom: 4px;
        color: var(--od-primary);
        font-size: var(--ff-font-table);
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }
    .od-page .od-order-code:hover {
        color: #b94732;
        text-decoration: underline;
    }
    .od-page .od-date,
    .od-page .od-time {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-top: 3px;
        color: #64748b;
        font-size: var(--ff-font-small);
        font-weight: 400;
        white-space: nowrap;
    }
    .od-page .od-date i,
    .od-page .od-time i {
        width: 13px;
        flex-shrink: 0;
        text-align: center;
        color: #8490a3;
        font-size: 11px;
    }

    /* ==================== KHÁCH HÀNG ==================== */
    .od-page .od-recipient {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
        width: 100%;
        min-width: 0;
    }
    .od-page .od-customer-name {
        display: block;
        margin: 0;
        color: var(--od-text);
        font-size: var(--ff-font-table);
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }
    .od-page .od-recipient-phone {
        display: flex;
        align-items: center;
        gap: 5px;
        color: #64748b;
        font-size: var(--ff-font-small);
        font-weight: 400;
        line-height: 1.5;
        white-space: nowrap;
    }
    .od-page .od-recipient-phone i {
        flex-shrink: 0;
        width: 13px;
        color: #8490a3;
        font-size: 11px;
        text-align: center;
    }
    .od-page .od-recipient-phone.is-empty {
        color: var(--od-muted);
    }

    /* ==================== TỔNG TIỀN ==================== */
    .od-page .od-total-price {
        display: block;
        margin: 0;
        color: var(--od-primary);
        font-size: var(--ff-font-table);
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        text-align: left;
    }
    .od-page .od-price-heading,
    .od-page .od-price-cell {
        text-align: left !important;
    }

    /* ==================== THANH TOÁN ==================== */
    .od-page .od-payment-info {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
        min-width: 0;
    }
    .od-page .od-payment-label {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        max-width: 100%;
        padding: 5px 8px;
        border-radius: 7px;
        background: #fff5dc;
        color: #92600d;
        font-size: var(--ff-font-badge);
        font-weight: 600;
        line-height: 1.4;
        white-space: normal;
        overflow-wrap: normal;
    }
    .od-page .od-payment-label i {
        flex-shrink: 0;
        font-size: 11px;
    }
    .od-page .od-payment-label.is-paid {
        background: #e9f9ef;
        color: #15803d;
    }
    .od-page .od-payment-label.is-other {
        background: #f1f5f9;
        color: #465367;
    }
    .od-page .od-payment-method {
        display: block;
        color: #64748b;
        font-size: var(--ff-font-small);
        font-weight: 400;
        white-space: nowrap;
    }

    /* ==================== TRẠNG THÁI ĐƠN ==================== */
    .od-page .od-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        max-width: 100%;
        padding: 5px 8px;
        border: none;
        border-radius: 7px;
        font-size: var(--ff-font-badge);
        font-weight: 600;
        line-height: 1.4;
        white-space: nowrap;
    }
    .od-page .od-status-pill::before {
        content: '';
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }
    .od-status-pending {
        background: #fff5dc;
        color: #b45309;
    }
    .od-status-preparing {
        background: #f3e8ff;
        color: #7c3aed;
    }
    .od-status-shipping {
        background: #eaf2ff;
        color: #2563eb;
    }
    .od-status-delivered {
        background: #e9f9ef;
        color: #15803d;
    }
    .od-status-cancelled {
        background: #feecec;
        color: #dc2626;
    }
    .od-status-unknown {
        background: #f1f3f6;
        color: #64748b;
    }

    /* ==================== THAO TÁC ==================== */
    .od-page .od-actions {
        display: flex !important;
        flex-direction: row !important;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: nowrap !important;
        gap: 5px;
        width: 100%;
        min-width: 210px;
        white-space: nowrap;
    }
    .od-page .od-update-form {
        display: flex !important;
        flex-direction: row !important;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: nowrap !important;
        flex-shrink: 0 !important;
        gap: 5px;
        width: auto !important;
        min-width: 0;
        margin: 0;
        padding: 0;
    }
    .od-page .od-status-select {
        width: 120px !important;
        min-width: 120px !important;
        max-width: 120px !important;
        height: 34px !important;
        min-height: max(34px, var(--ff-touch-size));
        flex-shrink: 0 !important;
        padding: 5px 7px;
        margin: 0;
        border: 1px solid #dce1e9;
        border-radius: 7px;
        background: #fff;
        color: #465367;
        font-size: var(--ff-font-control);
        font-weight: 500;
        line-height: normal;
        outline: none;
        cursor: pointer;
        text-overflow: ellipsis;
    }
    .od-page .od-status-select:focus {
        border-color: var(--od-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.08);
    }
    .od-page .od-save-button {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        flex-shrink: 0 !important;
        gap: 4px;
        width: 48px !important;
        min-width: 48px !important;
        height: 34px !important;
        min-height: max(34px, var(--ff-touch-size));
        padding: 5px;
        margin: 0;
        border: none;
        border-radius: 7px;
        background: var(--od-primary);
        color: #fff;
        font-size: var(--ff-font-control);
        font-weight: 600;
        white-space: nowrap !important;
        cursor: pointer;
        transition: .2s;
    }
    .od-page .od-save-button i {
        font-size: 11px;
    }
    .od-page .od-save-button:hover:not(:disabled) {
        background: #bc4934;
    }
    .od-page .od-save-button:disabled {
        background: #d9dde5;
        color: #fff;
        cursor: not-allowed;
    }
    .od-page .od-detail-button {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        flex-shrink: 0 !important;
        width: 32px !important;
        min-width: 32px !important;
        max-width: 32px !important;
        height: 34px !important;
        min-height: max(34px, var(--ff-touch-size));
        padding: 0;
        margin: 0;
        border: 1px solid #ffdfcc;
        border-radius: 7px;
        background: #fff;
        color: var(--od-primary);
        font-size: var(--ff-font-control);
        text-decoration: none;
        transition: .2s;
    }
    .od-page .od-detail-button i {
        font-size: 13px;
    }
    .od-page .od-detail-button:hover {
        background: #fff1e9;
        border-color: #f3c5b4;
        color: var(--od-primary);
        text-decoration: none;
    }

    /* ==================== DANH SÁCH TRỐNG ==================== */
    .od-page .od-empty-state {
        padding: 45px 20px !important;
        text-align: center !important;
    }
    .od-page .od-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        margin: 0 auto 12px;
        background: #fff1e9;
        color: var(--od-primary);
        border-radius: 50%;
        font-size: 24px;
    }
    .od-page .od-empty-title {
        margin: 0 0 5px;
        color: var(--od-text);
        font-size: 15px !important;
        font-weight: 600;
    }
    .od-page .od-empty-description {
        margin: 0;
        color: var(--od-muted);
        font-size: 12px !important;
    }

    /* ==================== PHÂN TRANG ==================== */
    .od-page .od-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 14px 20px;
        border-top: 1px solid var(--od-border);
        background: #fff;
    }
    .od-page .od-pagination-info {
        color: var(--od-muted);
        font-size: var(--ff-font-small);
    }
    .od-page .od-pagination-info strong {
        color: var(--od-text);
        font-size: var(--ff-font-small);
        font-weight: 600;
    }
    .od-page .od-pagination .admin-pagination {
        padding: 0;
        margin: 0;
        border: none;
    }
    .od-page .od-pagination nav {
        margin: 0;
    }
    .od-page .od-pagination .pagination {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
        padding: 0;
        margin: 0;
        list-style: none;
    }
    .od-page .od-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 5px 9px;
        background: #fff;
        border: 1px solid var(--od-border);
        border-radius: 7px;
        color: #64748b;
        font-size: 12px !important;
        text-decoration: none;
        transition: .2s;
    }
    .od-page .od-pagination .page-link:hover {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--od-primary);
    }
    .od-page .od-pagination .page-item.active .page-link {
        background: var(--od-primary);
        border-color: var(--od-primary);
        color: #fff;
    }
    .od-page .od-pagination .page-item.disabled .page-link {
        background: #f8fafc;
        color: #cbd5e1;
        pointer-events: none;
    }

    /* ==================== HƯỚNG DẪN VUỐT NGANG ==================== */
    .od-page .od-scroll-hint {
        display: none;
        margin: 0;
        padding: 9px 14px;
        color: #64748b;
        font-size: 12px !important;
        text-align: center;
        border-top: 1px solid var(--od-border);
    }

    /* ==================== RESPONSIVE ==================== */
    @container order-panel (max-width: 920px) {
        .od-page .od-scroll-hint {
            display: block;
        }
        .od-page .od-table th,
        .od-page .od-table td {
            padding: 10px 8px;
        }
    }
    @container order-panel (max-width: 760px) {
        .od-page .od-panel-heading {
            padding: 13px;
        }
        .od-page .od-status-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            padding: 10px;
            gap: 5px;
        }
        .od-page .od-status-tab {
            min-height: 36px;
            padding: 7px 10px;
        }
        .od-page .od-pagination {
            padding: 12px;
            justify-content: center;
        }
        .od-page .od-pagination-info {
            width: 100%;
            text-align: center;
        }
        .od-page .od-pagination .pagination {
            justify-content: center;
        }
    }
    @media (max-width: 767px) {
        .admin-page.od-page {
            gap: 12px;
        }
        .od-page .od-header {
            padding: 13px;
        }
        .od-page .od-header h1 {
            font-size: var(--ff-font-title);
        }
        .od-page .od-panel-heading h2 {
            font-size: var(--ff-font-heading);
        }
        .od-page .od-sort-form {
            width: 100%;
        }
        .od-page .od-sort-select {
            flex: 1;
            min-width: 0;
        }
        .od-page .od-filter-button {
            flex-shrink: 0;
        }
        .od-page .od-table {
            display: table !important;
            min-width: 920px;
            table-layout: fixed;
        }
        .od-page .od-table thead {
            display: table-header-group !important;
        }
        .od-page .od-table tbody {
            display: table-row-group !important;
        }
        .od-page .od-table tr {
            display: table-row !important;
        }
        .od-page .od-table th,
        .od-page .od-table td {
            display: table-cell !important;
            padding: 10px 8px;
            font-size: var(--ff-font-table);
        }
        .od-page .od-table th {
            white-space: nowrap !important;
        }
        .od-page .od-table td::before {
            display: none !important;
            content: none !important;
        }
        .od-page .od-scroll-hint {
            display: block;
        }
        .od-page .od-actions,
        .od-page .od-update-form {
            flex-direction: row !important;
            flex-wrap: nowrap !important;
        }
        .od-page .od-status-select,
        .od-page .od-save-button,
        .od-page .od-detail-button {
            height: 34px !important;
            flex-shrink: 0 !important;
        }
    }
    /* Thu gọn chữ trong các ô phụ, giữ nội dung chính dễ đọc. */
    .admin-page.od-page .od-header h1 { font-size: var(--ff-font-title); }
    .admin-page.od-page .od-panel-heading h2 { font-size: var(--ff-font-heading); }
    .admin-page.od-page .od-table th { font-size: var(--ff-font-table); }
    .admin-page.od-page .od-table td .od-order-code,
    .admin-page.od-page .od-table td .od-customer-name,
    .admin-page.od-page .od-table td .od-total-price { font-size: var(--ff-font-table); }
    .admin-page.od-page .od-table td .od-date,
    .admin-page.od-page .od-table td .od-time,
    .admin-page.od-page .od-table td .od-recipient-phone,
    .admin-page.od-page .od-table td .od-payment-method,
    .admin-page.od-page .od-total-count { font-size: var(--ff-font-small); }
    .admin-page.od-page .od-table td .od-payment-label,
    .admin-page.od-page .od-table td .od-status-pill { font-size: var(--ff-font-badge); }
    .admin-page.od-page .od-table td .od-status-select,
    .admin-page.od-page .od-table td .od-save-button,
    .admin-page.od-page .od-status-tab,
    .admin-page.od-page .od-sort-select,
    .admin-page.od-page .od-filter-button { font-size: var(--ff-font-control); }
    .admin-page.od-page .od-table td .od-payment-label,
    .admin-page.od-page .od-table td .od-status-pill { padding: 4px 6px; line-height: 1.4; }
    .admin-page.od-page .od-table td .od-status-pill { white-space: normal; overflow-wrap: normal; }
    .admin-page.od-page .od-table td { padding-top: 10px; padding-bottom: 10px; }
    .admin-page.od-page .od-table td .od-detail-button i { font-size: 12px !important; }
    @media (max-width: 767px) {
        .admin-page.od-page .od-header h1 { font-size: var(--ff-font-title); }
        .admin-page.od-page .od-panel-heading h2 { font-size: var(--ff-font-heading); }
    }

    .od-page .od-merged-heading { padding:12px 16px; gap:8px; }
    .od-page .od-merged-heading h1 { margin:0; font-size:var(--ff-font-title,16px); font-weight:700; line-height:1.4; }
    .od-page .od-panel .od-sort-form { display:grid; grid-template-columns:minmax(0,2fr) minmax(130px,1fr) auto; align-items:center; gap:8px; padding:10px 16px; width:100%; border-bottom:1px solid var(--od-border); }
    .od-page .od-panel .od-sort-select, .od-page .od-panel .od-filter-button { width:100%; min-width:0; height:34px; min-height:max(34px,var(--ff-touch-size,34px)); padding:6px 10px; font-size:var(--ff-font-control,12px); }
    .od-page .od-panel .od-filter-button { min-width:58px; }
    .od-page .od-search-message { margin:0; padding:8px 16px; color:#64748b; font-size:12px; }
    .od-page .od-search-message[hidden] { display:none !important; }
    @container order-panel (max-width:600px) {
        .od-page .od-panel .od-sort-form { grid-template-columns:minmax(0,1fr) auto; padding:10px 12px; }
        .od-page .od-panel .od-search-input { grid-column:1/-1; }
    }
</style>

<div class="admin-page od-page">
    <!-- ==================== TIÊU ĐỀ ==================== -->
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
        <div class="od-panel-heading od-merged-heading">
            <h1>DANH SÁCH ĐƠN HÀNG</h1>
            <span class="od-total-count" aria-live="polite">
                <i class="fa-solid fa-receipt"></i>
                {{ $orders->total() }} đơn hàng
            </span>
        </div>
        <form class="od-sort-form"
              method="GET"
              action="{{ route('admin.orders.index') }}">

            @if($activeStatus !== null)
                <input type="hidden"
                       name="status"
                       value="{{ $activeStatus }}">
            @endif

            <input type="search" class="od-sort-select od-search-input" name="search" maxlength="100"
                   value="{{ $search }}" placeholder="Tìm mã đơn, người nhận, số điện thoại..."
                   aria-label="Tìm kiếm đơn hàng">
            <select class="od-sort-select"
                    name="sort"
                    aria-label="Sắp xếp đơn hàng">

                <option value="newest"
                        @selected($sort === 'newest')>
                    Đơn mới nhất
                </option>

                <option value="highest"
                        @selected($sort === 'highest')>
                    Giá trị cao nhất
                </option>

            </select>

            <button type="submit" class="od-filter-button">
                
                Lọc
            </button>
        </form>
        <p class="od-search-message" role="status" hidden></p>

        <!-- ==================== BỘ LỌC TRẠNG THÁI ==================== -->
        <div class="od-status-tabs"
             aria-label="Lọc trạng thái đơn hàng">

            @foreach($statusTabs as $statusTab)
                @php
                    $isStatusActive = $statusTab['value'] === null
                        ? $activeStatus === null
                        : (string) $activeStatus ===
                          (string) $statusTab['value'];

                    $tabQuery = ['sort' => $sort];
                    if ($search !== '') {
                        $tabQuery['search'] = $search;
                    }

                    if ($statusTab['value'] !== null) {
                        $tabQuery['status'] = $statusTab['value'];
                    }
                @endphp

                <a href="{{ route('admin.orders.index', $tabQuery) }}"
                   class="od-status-tab {{ $isStatusActive ? 'is-active' : '' }}"
                   @if($isStatusActive)
                       aria-current="page"
                   @endif>

                    @if(!empty($statusTab['icon']))
                        <i class="fa-solid {{ $statusTab['icon'] }}"
                           aria-hidden="true"></i>
                    @endif

                    {{ $statusTab['label'] }}
                </a>
            @endforeach
        </div>

        <!-- ==================== BẢNG ĐƠN HÀNG ==================== -->
        <div class="od-table-scroll">
            <table class="od-table"
                   role="table"
                   aria-label="Danh sách đơn hàng">

                <colgroup>
                    <col class="od-col-order">
                    <col class="od-col-customer">
                    <col class="od-col-price">
                    <col class="od-col-payment">
                    <col class="od-col-status">
                    <col class="od-col-action">
                </colgroup>

                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col">Đơn hàng</th>
                        <th scope="col">Khách hàng</th>
                        <th scope="col" class="od-price-heading">
                            Tổng tiền
                        </th>
                        <th scope="col">Thanh toán</th>
                        <th scope="col">Trạng thái đơn</th>
                        <th scope="col" style="text-align:right;">
                            Thao tác
                        </th>
                    </tr>
                </thead>

                <tbody role="rowgroup">
                    @forelse($orders as $order)
                        @php
                            $status = (int) $order->status;
                            $statusLabel = $order->statusLabel;
                            $allowedStatuses = $order->allowedStatuses;

                            $statusClass = match($status) {
                                \App\Models\Order::STATUS_PENDING
                                    => 'od-status-pending',

                                \App\Models\Order::STATUS_PREPARING
                                    => 'od-status-preparing',

                                \App\Models\Order::STATUS_DELIVERING,
                                \App\Models\Order::STATUS_AWAITING_RECEIPT
                                    => 'od-status-shipping',

                                \App\Models\Order::STATUS_DELIVERED
                                    => 'od-status-delivered',

                                \App\Models\Order::STATUS_CANCELLED
                                    => 'od-status-cancelled',

                                \App\Models\Order::STATUS_AWAITING_PAYMENT
                                    => 'od-status-pending',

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

                            $customerName = trim(
                                (string) ($order->customer_name ?? '')
                            );

                            $customerPhone = trim(
                                (string) ($order->customer_phone ?? '')
                            );

                            $paymentLabel = $order->paymentStatusLabel;

                            $isBankTransfer =
                                (int) $order->method ===
                                \App\Models\Order::PAYMENT_BANK_TRANSFER;

                            $paymentMethod = $isBankTransfer
                                ? 'Chuyển khoản'
                                : 'Tiền mặt (COD)';

                            $paymentClass = match($paymentLabel) {
                                'Đã thanh toán' => 'is-paid',
                                'Chưa thanh toán' => '',
                                'Chờ xác nhận thanh toán' => '',
                                default => 'is-other',
                            };

                            $paymentIcon = match($paymentLabel) {
                                'Đã thanh toán' => 'fa-circle-check',
                                'Chưa thanh toán' => 'fa-clock',
                                'Chờ xác nhận thanh toán' => 'fa-clock',
                                default => 'fa-circle-info',
                            };
                        @endphp

                        <tr role="row">
                            <!-- ==================== MÃ ĐƠN ==================== -->
                            <td role="cell" data-label="Đơn hàng">
                                <a class="od-order-code"
                                   href="{{ route('admin.orders.show', $order->id_order) }}"
                                   title="Xem chi tiết {{ $orderCode }}">

                                    #{{ $orderCode }}
                                </a>

                                <span class="od-date">
                                    <i class="fa-regular fa-calendar"
                                       aria-hidden="true"></i>

                                    {{ $createdDate?->format('d/m/Y') ?? '—' }}
                                </span>

                                @if($createdDate)
                                    <span class="od-time">
                                        <i class="fa-regular fa-clock"
                                           aria-hidden="true"></i>

                                        {{ $createdDate->format('H:i') }}
                                    </span>
                                @endif
                            </td>

                            <!-- ==================== KHÁCH HÀNG ==================== -->
                            <td role="cell" data-label="Khách hàng">
                                <div class="od-recipient">
                                    <strong class="od-customer-name">
                                        {{ $customerName !== '' ? $customerName : 'Khách hàng' }}
                                    </strong>

                                    <span class="od-recipient-phone {{ $customerPhone === '' ? 'is-empty' : '' }}">
                                        <i class="fa-solid fa-phone"
                                           aria-hidden="true"></i>

                                        {{ $customerPhone !== '' ? $customerPhone : 'Chưa có SĐT' }}
                                    </span>
                                </div>
                            </td>

                            <!-- ==================== TỔNG TIỀN ==================== -->
                            <td role="cell"
                                data-label="Tổng tiền"
                                class="od-price-cell">

                                <strong class="od-total-price">
                                    {{ number_format(
                                        (int) $order->total_price,
                                        0,
                                        ',',
                                        '.'
                                    ) }} đ
                                </strong>
                            </td>

                            <!-- ==================== THANH TOÁN ==================== -->
                            <td role="cell" data-label="Thanh toán">
                                <div class="od-payment-info">
                                    <span class="od-payment-label {{ $paymentClass }}">
                                        <i class="fa-solid {{ $paymentIcon }}"
                                           aria-hidden="true"></i>

                                        {{ $paymentLabel }}
                                    </span>

                                    <span class="od-payment-method">
                                        {{ $paymentMethod }}
                                    </span>
                                </div>
                            </td>

                            <!-- ==================== TRẠNG THÁI ĐƠN ==================== -->
                            <td role="cell" data-label="Trạng thái đơn">
                                <span class="od-status-pill {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            <!-- ==================== THAO TÁC ==================== -->
                            <td role="cell" data-label="Thao tác">
                                <div class="od-actions">

                                    @if(!$isFinalStatus)
                                        <form action="{{ route('admin.orders.update-status', $order->id_order) }}"
                                              method="POST"
                                              class="od-update-form">

                                            @csrf

                                            <input type="hidden"
                                                   name="expected_status"
                                                   value="{{ $status }}">

                                            <select name="status"
                                                    class="od-status-select"
                                                    data-original-status="{{ $status }}"
                                                    aria-label="Trạng thái đơn {{ $orderCode }}"
                                                    title="{{ $statusLabel }}">

                                                <option value="{{ $status }}"
                                                        selected>
                                                    {{ $statusLabel }}
                                                </option>

                                                @foreach($allowedStatuses as $statusValue)
                                                    <option value="{{ $statusValue }}">
                                                        {{
                                                            $status === \App\Models\Order::STATUS_PENDING
                                                            &&
                                                            $statusValue === \App\Models\Order::STATUS_PREPARING
                                                            ? 'Nhận đơn'
                                                            : $orderStatuses[$statusValue]
                                                        }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <button type="submit"
                                                    class="od-save-button"
                                                    title="Lưu trạng thái đơn hàng"
                                                    disabled>

                                                <i class="fa-solid fa-check"></i>
                                                Lưu
                                            </button>
                                        </form>
                                    @endif

                                    <!-- XEM CHI TIẾT ĐƠN HÀNG -->
                                    <a class="od-detail-button"
                                       href="{{ route('admin.orders.show', $order->id_order) }}"
                                       title="Xem chi tiết đơn hàng"
                                       aria-label="Xem chi tiết {{ $orderCode }}">

                                        <i class="fa-regular fa-eye"></i>
                                    </a>

                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr role="row">
                            <td colspan="6" class="od-empty-state">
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

        <!-- ==================== HƯỚNG DẪN VUỐT NGANG ==================== -->
        <p class="od-scroll-hint">
            <i class="fa-solid fa-arrows-left-right"
               aria-hidden="true"></i>

            Vuốt ngang để xem đầy đủ thông tin đơn hàng.
        </p>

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

                    <strong>{{ $orders->total() }}</strong>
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
    function bindOrderUpdateForms() {
        const updateForms = document.querySelectorAll(
            '.od-update-form'
        );

        updateForms.forEach(function (form) {
            if (form.dataset.odBound) return;
            form.dataset.odBound = '1';
            const select = form.querySelector(
                '.od-status-select'
            );

            const saveButton = form.querySelector(
                '.od-save-button'
            );

            if (!select || !saveButton) {
                return;
            }

            const originalStatus = select.dataset.originalStatus;

            let submitting = false;

            // Chỉ bật nút lưu khi trạng thái thay đổi.
            function updateSaveButton() {
                saveButton.disabled =
                    submitting ||
                    !select.value.length ||
                    select.selectedOptions[0]?.disabled ||
                    select.value === originalStatus;

                select.title =
                    select.selectedOptions[0]?.textContent.trim() || '';
            }

            select.addEventListener('change', function () {
                updateSaveButton();
            });

            // Kiểm tra trước khi cập nhật trạng thái.
            form.addEventListener('submit', function (event) {
                if (
                    submitting ||
                    !select.value.length ||
                    select.selectedOptions[0]?.disabled ||
                    select.value === originalStatus
                ) {
                    event.preventDefault();
                    return;
                }

                const newStatus = select.value;

                // Xác nhận hủy đơn hàng.
                if (
                    newStatus ===
                    String(@json(\App\Models\Order::STATUS_CANCELLED))
                ) {
                    const confirmed = window.confirm(
                        'Bạn có chắc chắn muốn hủy đơn hàng này không?'
                    );

                    if (!confirmed) {
                        event.preventDefault();
                        return;
                    }
                }

                // Xác nhận giao hàng thành công.
                if (
                    newStatus ===
                    String(@json(\App\Models\Order::STATUS_AWAITING_RECEIPT))
                ) {
                    const confirmed = window.confirm(
                        'Xác nhận cửa hàng đã giao món? Khách sẽ xác nhận nhận món sau.'
                    );

                    if (!confirmed) {
                        event.preventDefault();
                        return;
                    }
                }

                submitting = true;

                saveButton.disabled = true;

                saveButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i>';
            });

            updateSaveButton();
        });
    }


    document.addEventListener('DOMContentLoaded', function () {
        bindOrderUpdateForms();
        const panel = document.querySelector('.od-page .od-panel');
        if (!panel) return;
        const form = panel.querySelector('.od-sort-form');
        const search = form.querySelector('[name="search"]');
        const sort = form.querySelector('[name="sort"]');
        const message = panel.querySelector('.od-search-message');
        let timer, controller, version = 0, composing = false;
        function invalidate() {
            clearTimeout(timer);
            controller?.abort();
            version++;
        }
        function targetUrl() {
            const url = new URL(window.location.href);
            url.search = new URLSearchParams(new FormData(form)).toString();
            if (!search.value.trim()) url.searchParams.delete('search');
            return url;
        }
        async function load(url) {
            invalidate();
            const current = version;
            controller = new AbortController();
            message.hidden = false;
            message.textContent = 'Đang tìm kiếm...';
            try {
                const response = await fetch(url, {signal:controller.signal, headers:{'Accept':'text/html'}, cache:'no-store'});
                if (!response.ok) throw new Error('HTTP '+response.status);
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (current !== version) return;
                const next = doc.querySelector('.od-page .od-panel');
                const selectors = ['.od-total-count','.od-status-tabs','.od-table-scroll','.od-pagination'];
                if (!next || selectors.some(s => !next.querySelector(s) || !panel.querySelector(s))) throw new Error('Invalid response');
                selectors.forEach(s => panel.querySelector(s).replaceWith(next.querySelector(s)));
                history.replaceState(history.state, '', url);
                message.hidden = true;
                bindOrderUpdateForms();
            } catch (error) {
                if (current !== version || error.name === 'AbortError') return;
                message.textContent = 'Không thể cập nhật kết quả. Vui lòng nhấn Lọc để thử lại.';
            }
        }
        function schedule() {
            invalidate();
            if (!composing) timer = setTimeout(() => load(targetUrl()), 350);
        }
        search.addEventListener('compositionstart', () => { composing = true; invalidate(); });
        search.addEventListener('compositionend', () => { composing = false; schedule(); });
        search.addEventListener('input', schedule);
        sort.addEventListener('change', () => load(targetUrl()));
        form.addEventListener('submit', e => { e.preventDefault(); if (!composing) load(targetUrl()); });
        panel.addEventListener('click', e => {
            const tab = e.target.closest('.od-status-tab');
            if (!tab || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            e.preventDefault();
            const url = targetUrl();
            const status = new URL(tab.href).searchParams.get('status');
            const old = form.querySelector('[name="status"]');
            if (old) old.remove();
            if (status !== null) {
                const input = document.createElement('input');
                input.type = 'hidden'; input.name = 'status'; input.value = status;
                form.append(input); url.searchParams.set('status', status);
            } else url.searchParams.delete('status');
            load(url);
        });
    });

    // Tải lại dữ liệu khi trình duyệt khôi phục trang cũ.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
</script>

@endsection
