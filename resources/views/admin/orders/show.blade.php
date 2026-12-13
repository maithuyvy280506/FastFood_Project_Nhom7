@extends('layouts.app')

@section('content')
@php
    $title = 'Chi tiết đơn hàng';
    $isBankTransfer = $order->isBankTransfer();
    $isDelivered = (int) $order->status === \App\Models\Order::STATUS_DELIVERED;
    $isCancelled = (int) $order->status === \App\Models\Order::STATUS_CANCELLED;
    $hasPayment = $order->paid_at !== null;
    $isRefundAdmin = (int) session('user_role', -1) === 1;
    $canConfirmCod = (int) $order->method === \App\Models\Order::PAYMENT_COD && $isDelivered && !$hasPayment
        && in_array((int) session('user_role', -1), [1, 2], true);

    $isFinalStatus = in_array((int) $order->status, [
        \App\Models\Order::STATUS_DELIVERED,
        \App\Models\Order::STATUS_CANCELLED,
    ], true);

    $orderStatuses = [
        \App\Models\Order::STATUS_PENDING => 'Chờ xác nhận',
        \App\Models\Order::STATUS_PREPARING => 'Đang chuẩn bị',
        \App\Models\Order::STATUS_DELIVERING => 'Đang giao',
        \App\Models\Order::STATUS_AWAITING_RECEIPT => 'Đã giao',
        \App\Models\Order::STATUS_CANCELLED => 'Đã hủy',
    ];

    // Xử lý đường dẫn ảnh
    $getImageUrl = function ($image) {
        $image = trim((string) $image);
        if ($image === '') return null;

        $image = str_replace('\\', '/', $image);

        if (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://'])) {
            return $image;
        }

        $image = ltrim($image, '/');

        if (\Illuminate\Support\Str::startsWith($image, 'storage/app/public/')) {
            return asset('storage/'.\Illuminate\Support\Str::after($image, 'storage/app/public/'));
        }

        if (\Illuminate\Support\Str::startsWith($image, 'public/')) {
            return asset(\Illuminate\Support\Str::after($image, 'public/'));
        }

        if (\Illuminate\Support\Str::startsWith($image, 'storage/')) {
            return asset($image);
        }

        if (is_file(public_path($image))) {
            return asset($image);
        }

        return asset('storage/'.$image);
    };
@endphp

<style>
    /* CẤU HÌNH CHUNG */
    .od-page {
        --od-primary: #d65c43;
        --od-text: #293548;
        --od-muted: #8490a3;
        --od-border: #e7eaf0;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        font-family: inherit;
        font-size: 13px;
        color: var(--od-text);
        line-height: 1.6;
    }
    .od-page *, .od-page *::before, .od-page *::after {
        box-sizing: border-box;
    }
    .od-page button, .od-page select {
        font-family: inherit;
    }

    /* TIÊU ĐỀ */
    .od-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 20px 24px;
        margin-bottom: 20px;
        background: #fff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
    }
    .od-header h1 {
        margin: 0;
        font-size: var(--ff-font-title);
        font-weight: 700;
        line-height: 1.4;
    }
    .od-order-code {
        color: var(--od-primary);
    }
    .od-back-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 15px;
        background: #fff;
        border: 1px solid #dce1e9;
        border-radius: 8px;
        color: #64748b;
        font-size: var(--ff-font-control);
        font-weight: 600;
        text-decoration: none;
        transition: .2s;
    }
    .od-back-button:hover {
        background: #fff1e9;
        border-color: #ffdfcc;
        color: var(--od-primary);
        text-decoration: none;
    }

    /* THÔNG BÁO */
    .od-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 13px 16px;
        margin-bottom: 15px;
        border-radius: 8px;
        font-size: 13px;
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

    /* BỐ CỤC CHI TIẾT */
    .od-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(280px, 1fr);
        align-items: start;
        gap: 20px;
        width: 100%;
    }
    .od-aside {
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-width: 0;
    }
    .od-panel {
        width: 100%;
        min-width: 0;
        background: #fff;
        border: 1px solid var(--od-border);
        border-radius: 12px;
        box-shadow: 0 4px 18px rgba(30,41,59,.04);
        overflow: hidden;
    }
    .od-panel-heading {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 18px 20px;
        border-bottom: 1px solid var(--od-border);
    }
    .od-panel-heading i {
        color: var(--od-primary);
        font-size: 16px;
    }
    .od-panel-heading h2 {
        margin: 0;
        font-size: var(--ff-font-heading);
        font-weight: 700;
        color: var(--od-text);
    }

    /* BẢNG MÓN ĂN */
    .od-table-scroll {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
    }
    .od-table {
        width: 100%;
        min-width: 470px;
        table-layout: fixed;
        border-collapse: collapse;
    }
    .od-table thead {
        background: #f8fafc;
    }
    .od-table th {
        padding: 13px 10px;
        border-bottom: 1px solid var(--od-border);
        color: #64748b;
        font-size: var(--ff-font-table);
        font-weight: 600;
        text-align: left;
    }
    .od-table td {
        padding: 16px 10px;
        border-bottom: 1px solid #eef0f4;
        vertical-align: top;
        font-size: var(--ff-font-table);
        overflow-wrap: anywhere;
    }
    .od-table tbody tr:hover {
        background: #fffaf7;
    }
    .od-table tbody tr:last-child td {
        border-bottom: none;
    }
    .od-table th:nth-child(1) {
        width: 52%;
    }
    .od-table th:nth-child(2) {
        width: 12%;
    }
    .od-table th:nth-child(3) {
        width: 17%;
    }
    .od-table th:nth-child(4) {
        width: 19%;
    }
    .od-center {
        text-align: center !important;
    }
    .od-right {
        text-align: right !important;
    }

    /* THÔNG TIN MÓN ĂN */
    .od-food {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
    }
    .od-food-image {
        position: relative;
        width: 62px;
        height: 62px;
        flex-shrink: 0;
        border: 1px solid #eef0f4;
        border-radius: 8px;
        background: #f8fafc;
        overflow: hidden;
    }
    .od-food-image img {
        position: relative;
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        background: #fff;
        z-index: 1;
    }
    .od-food-image img[hidden] {
        display: none !important;
    }
    .od-image-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #cbd5e1;
        font-size: 22px;
    }
    .od-food-info {
        flex: 1;
        min-width: 0;
    }
    .od-food-name {
        display: block;
        color: var(--od-text);
        font-size: 13px;
        font-weight: 700;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    /* PHÂN LOẠI VÀ TOPPING */
    .od-variants {
        margin-top: 9px;
    }
    .od-variant-label {
        display: block;
        margin-bottom: 5px;
        color: #64748b;
        font-size: var(--ff-font-badge);
        font-weight: 600;
    }
    .od-variant-list {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 5px;
    }
    .od-variant-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        max-width: 100%;
        padding: 4px 7px;
        color: #c75b38;
        font-size: 11px;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    /* GHI CHÚ RIÊNG TỪNG MÓN */
    .od-item-note {
        margin-top: 9px;
        padding: 8px 10px;
        border-left: 3px solid #f59e0b;
        border-radius: 5px;
        background: #fffbeb;
        color: #92400e;
        font-size: 11px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }
    .od-item-note strong {
        font-weight: 700;
    }
    .od-item-note i {
        margin-right: 4px;
        color: #d97706;
    }
    .od-note-content {
        white-space: pre-wrap;
    }
    /* SỐ LƯỢNG VÀ GIÁ TIỀN */
    .od-quantity {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        padding: 4px 7px;
        background: #f1f5f9;
        border-radius: 6px;
        color: #465367;
        font-size: var(--ff-font-small);
        font-weight: 600;
        white-space: nowrap;
    }
    .od-unit-price {
        color: #465367;
        font-size: var(--ff-font-small);
        white-space: nowrap;
    }
    .od-line-total {
        color: var(--od-primary);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* TỔNG TIỀN */
    .od-total-box {
        margin: 16px 20px 20px;
        padding: 16px;
        border: 1px solid var(--od-border);
        border-radius: 9px;
        background: #f8fafc;
    }
    .od-total-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
        color: #64748b;
        font-size: 13px;
    }
    .od-total-row strong {
        color: var(--od-text);
        font-weight: 600;
        white-space: nowrap;
    }
    .od-discount strong {
        color: #15803d;
    }
    .od-grand-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-top: 15px;
        margin-top: 15px;
        border-top: 1px dashed #cbd5e1;
    }
    .od-grand-total span {
        font-size: 13px;
        font-weight: 700;
    }
    .od-grand-total strong {
        color: var(--od-primary);
        font-size: 21px;
        font-weight: 800;
        white-space: nowrap;
    }

    /* THÔNG TIN ĐƠN HÀNG */
    .od-info-list {
        padding: 7px 20px 18px;
        margin: 0;
    }
    .od-info-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #eef0f4;
    }
    .od-info-row:last-child {
        border-bottom: none;
    }
    .od-info-row dt {
        color: #64748b;
        font-size: 12px;
        font-weight: 500;
        flex-shrink: 0;
    }
    .od-info-row dd {
        margin: 0;
        color: var(--od-text);
        font-size: 12px;
        font-weight: 600;
        text-align: right;
        overflow-wrap: anywhere;
        min-width: 0;
    }
    .od-info-row-full {
        flex-direction: column;
        gap: 8px;
    }
    .od-info-row-full dd {
        width: 100%;
        text-align: left;
    }
    .od-payment-time {
        display: block;
        color: #64748b;
        font-weight: 400;
    }
    .od-highlight {
        color: var(--od-primary) !important;
    }
    .od-general-note {
        padding: 10px 12px;
        border: 1px solid #fde68a;
        border-radius: 7px;
        background: #fffbeb;
        color: #92400e;
        font-size: 12px;
        font-weight: 500;
        line-height: 1.7;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }
    .od-address {
        padding: 11px 12px;
        border-radius: 7px;
        background: #f8fafc;
        color: #465367;
        font-weight: 500;
        line-height: 1.7;
    }

    /* CẬP NHẬT TRẠNG THÁI */
    .od-status-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        width: 100%;
        margin: 0;
    }
    .od-status-select {
        flex: 1;
        min-width: 120px;
        height: 38px;
        padding: 8px 10px;
        border: 1px solid #dce1e9;
        border-radius: 7px;
        background: #fff;
        color: var(--od-text);
        font-size: var(--ff-font-control);
        outline: none;
    }
    .od-status-select:focus {
        border-color: var(--od-primary);
        box-shadow: 0 0 0 3px rgba(214,92,67,.1);
    }
    .od-save-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 8px 13px;
        border: none;
        border-radius: 7px;
        background: var(--od-primary);
        color: #fff;
        font-size: var(--ff-font-control);
        font-weight: 600;
        cursor: pointer;
    }
    .od-save-button:hover {
        background: #bd4933;
    }
    .od-status-locked {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #94a3b8;
        font-size: 12px;
        font-weight: 500;
    }

    /* KHÔNG CÓ MÓN ĂN */
    .od-empty {
        padding: 40px 15px !important;
        color: #94a3b8;
        text-align: center;
    }
    .od-empty i {
        display: block;
        margin-bottom: 12px;
        font-size: 28px;
        color: var(--od-primary);
    }

    /* RESPONSIVE */
    @media (max-width: 1200px) {
        .od-grid {
            grid-template-columns: minmax(0, 1.6fr) minmax(260px, 1fr);
            gap: 15px;
        }
        .od-aside {
            gap: 15px;
        }
        .od-food-image {
            width: 48px;
            height: 48px;
        }
        .od-food {
            gap: 8px;
        }
        .od-table th, .od-table td {
            padding: 13px 8px;
        }
    }
    @container admin-content (max-width: 820px) {
        .od-grid {
            grid-template-columns: minmax(0, 1fr);
        }
        .od-aside {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @container admin-content (max-width: 760px) {
        .od-page .od-items-table tbody .od-food-cell {
            padding-bottom: 10px;
            border-bottom: 1px solid var(--od-border);
        }
        .od-food:not(:has(.od-variants, .od-item-note)) {
            align-items: center;
        }
        .od-quantity {
            padding-block: 0;
        }
        .od-unit-price,
        .od-line-total {
            white-space: normal;
        }
        .od-back-button,
        .od-status-form :is(.od-status-select, .od-save-button) {
            min-height: 44px;
        }
    }
    @container admin-content (max-width: 560px) {
        .od-grid,
        .od-aside {
            gap: 12px;
        }
        .od-header h1 {
            font-size: var(--ff-font-title);
        }
        .od-aside {
            grid-template-columns: minmax(0, 1fr);
        }
        .od-panel-heading {
            padding: 15px;
        }
        .od-total-box {
            margin: 8px;
            padding: 12px;
        }
        .od-total-row {
            margin-bottom: 6px;
        }
        .od-grand-total {
            margin-top: 10px;
            padding-top: 10px;
        }
        .od-grand-total strong {
            font-size: 18px;
        }
    }
    /* Khối xác nhận thanh toán riêng */
    .od-page .od-confirm-payment { padding: 14px 20px 18px; }
    .od-page .od-confirm-payment .od-info-list { padding: 0; }
    .od-page .od-payment-notice { margin: 10px 0; padding: 10px 12px; border-radius: 7px; background: #fff5dc; color: #92600d; font-size: var(--ff-font-small,12px); }
    .od-page .od-payment-notice.is-paid { background: #e9f9ef; color: #15803d; }
    .od-page .od-cod-confirm-form { margin: 12px 0 0; }
    .od-page .od-cod-confirm-button { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 38px; padding: 8px 12px; border: 1px solid #15803d; border-radius: 7px; background: #15803d; color: #fff; font-size: var(--ff-font-control,12px); font-weight: 600; cursor: pointer; }
    .od-page .od-cod-confirm-button:disabled { opacity: .6; cursor: wait; }
    .od-page .od-refund-body { padding:14px 20px 18px; font-size:var(--ff-font-text,12px); }
    .od-page .od-refund-body p { margin:8px 0; overflow-wrap:anywhere; }
    .od-page .od-refund-summary { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px; background:#fff2eb; border-radius:7px; }
    .od-page .od-refund-summary strong { color:var(--od-primary); font-size:var(--ff-font-price,16px); white-space:nowrap; }
    .od-page .od-refund-link { color:var(--od-primary); font-weight:600; display:inline-block; margin:4px 0 12px; }
    .od-page #refundReconcileForm { display:grid; gap:8px; margin:0; }
    .od-page #refundReconcileForm > input { width:100%; min-width:0; height:38px; border:1px solid #dce1e9; border-radius:7px; padding:8px 10px; font:inherit; }
    .od-page #refundReconcileForm > label { font-weight:600; }
    .od-page .od-refund-check { display:flex; align-items:flex-start; gap:8px; font-weight:400 !important; }
    .od-page .od-refund-check input { flex-shrink:0; accent-color:var(--od-primary); }
    .od-page #refundReconcileForm .od-save-button { width:100%; height:auto; min-height:44px; }
    .od-page .od-refund-error { color:#b91c1c; }
    .od-page .od-refund-hint { color:#64748b; font-size:11px; }
    .od-page .od-header-actions { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
    .od-page .od-header-actions .od-back-button { min-height:38px; }
    .od-page #printOrderInvoice { min-height:38px; }

    .od-page .od-header-actions { max-width:100%; }
    .od-page #printOrderInvoice { display:inline-flex !important; white-space:nowrap; }
    @media (max-width:767px) {
        .od-page .od-header-actions { width:100%; gap:8px; }
        .od-page .od-header-actions > * { flex:1 1 auto; min-height:44px; justify-content:center; }
    }
    #invoicePreview[hidden] { display:none !important; }
    #invoicePreview { position:fixed; inset:0; z-index:2147483000; background:rgba(15,23,42,.6); overflow:auto; overscroll-behavior:contain; padding:16px; color:#222; font:14px/1.5 Arial,sans-serif; }
    #invoicePreview * { box-sizing:border-box; }
    #invoicePreview .invoice-shell { max-width:800px; margin:0 auto; background:white; border-radius:10px; overflow:hidden; }
    #invoicePreview .invoice-toolbar { position:sticky; top:0; background:white; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; padding:12px; border-bottom:1px solid #ddd; z-index:1; }
    #invoicePreview .invoice-toolbar button { font:600 13px Arial,sans-serif; border:0; border-radius:7px; padding:10px 14px; min-height:44px; cursor:pointer; }
    #invoicePreviewPrint { background:#d65c43; color:#fff; }
    #invoicePreviewClose { background:#eef0f4; color:#293548; }
    #invoicePreview .invoice { display:block; width:100%; max-width:760px; margin:auto; padding:20px; color:#222; background:white; }
    #invoicePreview .invoice header { position:static; display:block; text-align:center; border-bottom:2px solid #222; padding:0 0 12px; background:white; color:#222; }
    #invoicePreview .invoice h1 { font-size:23px; margin:0; color:#222; }
    #invoicePreview .invoice h2 { font-size:19px; margin:8px 0; color:#222; }
    #invoicePreview .invoice p { margin:8px 0; }
    #invoicePreview .invoice .info { display:grid; gap:6px; margin:16px 0; overflow-wrap:anywhere; }
    #invoicePreview .invoice table { display:table; width:100%; table-layout:fixed; border-collapse:collapse; font-size:13px; }
    #invoicePreview .invoice th, #invoicePreview .invoice td { border:1px solid #aaa; padding:8px; text-align:right; vertical-align:top; overflow-wrap:anywhere; }
    #invoicePreview .invoice th:first-child, #invoicePreview .invoice td:first-child { text-align:left; width:46%; white-space:pre-wrap; }
    #invoicePreview .invoice th:nth-child(2) { width:12%; }
    #invoicePreview .invoice .totals { margin:16px 0 0 auto; max-width:350px; break-inside:avoid; }
    #invoicePreview .invoice .totals div { display:flex; justify-content:space-between; gap:12px; padding:5px 0; }
    #invoicePreview .invoice .grand { border-top:2px solid #222; font-size:16px; }
    #invoicePreview .invoice .note { white-space:pre-wrap; overflow-wrap:anywhere; }
    #invoicePreview .invoice .notice { font-weight:bold; }
    #invoicePreview .invoice footer { position:static; display:block; text-align:center; background:white; color:#222; border-top:1px dashed #aaa; margin-top:24px; padding-top:12px; font-size:12px; }
    @media (max-width:480px) {
        #invoicePreview { padding:8px; }
        #invoicePreview .invoice { padding:12px; font-size:12px; }
        #invoicePreview .invoice h1 { font-size:19px; }
        #invoicePreview .invoice h2 { font-size:16px; }
        #invoicePreview .invoice table { font-size:11px; }
        #invoicePreview .invoice th, #invoicePreview .invoice td { padding:5px 3px; }
    }
    @page { size:A4; margin:14mm; }
    @media print {
        html, body.invoice-print-active { height:auto !important; overflow:visible !important; }
        body.invoice-print-active { display:block !important; margin:0 !important; padding:0 !important; background:white !important; }
        body.invoice-print-active > :not(#invoicePreview) { display:none !important; }
        body.invoice-print-active #invoicePreview { position:static !important; display:block !important; overflow:visible !important; height:auto !important; padding:0 !important; background:white !important; }
        #invoicePreview .invoice-shell { max-width:none; overflow:visible; border-radius:0; }
        #invoicePreview .invoice-toolbar { display:none !important; }
        #invoicePreview .invoice { max-width:none; padding:0; font-size:13px; }
        #invoicePreview .invoice thead { display:table-header-group; }
        #invoicePreview .invoice tr { break-inside:avoid; page-break-inside:avoid; }
    }

</style>

<div class="admin-page od-page">
    <!-- THÔNG BÁO -->
    @if(session('success'))
        <div class="od-alert od-alert-success">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="od-alert od-alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="od-alert od-alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <!-- TIÊU ĐỀ -->
    <div class="od-header admin-page-header">
        <h1>
            CHI TIẾT ĐƠN HÀNG:
            <span class="od-order-code">#{{ $orderCode }}</span>
        </h1>
        <div class="od-header-actions">
            <button type="button" id="printOrderInvoice" class="od-save-button"><i class="fa-solid fa-print"></i> In hóa đơn</button>
        <a href="{{ route('admin.orders.index') }}" class="od-back-button">
            <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
        </a>
        </div>
    </div>

    <div class="od-grid">
        <!-- DANH SÁCH MÓN ĂN -->
        <section class="od-panel">
            <div class="od-panel-heading">
                <i class="fa-solid fa-utensils"></i>
                <h2>DANH SÁCH MÓN ĂN CẦN LÀM</h2>
            </div>
            <div class="od-table-scroll">
                <table role="table" aria-label="Món ăn trong đơn hàng" class="admin-table-cards od-table od-items-table">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader" scope="col">Món ăn &amp; Yêu cầu</th>
                            <th role="columnheader" scope="col" class="od-center">SL</th>
                            <th role="columnheader" scope="col" class="od-right">Đơn giá</th>
                            <th role="columnheader" scope="col" class="od-right">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @forelse($items as $item)
                            @php
                                $lineTotal = (int) $item->quantity * (int) $item->price;
                                $imageUrl = $getImageUrl($item->image ?? null);

                                // Lấy phân loại và topping đã lưu trong chi tiết đơn hàng
                                $rawVariants = $item->variants_selected ?? [];

                                // Hỗ trợ dữ liệu JSON và dữ liệu mảng
                                if (is_string($rawVariants)) {
                                    $decodedVariants = json_decode($rawVariants, true);

                                    if (is_array($decodedVariants)) {
                                        $rawVariants = $decodedVariants;
                                    } elseif (is_string($decodedVariants)) {
                                        $rawVariants = [$decodedVariants];
                                    } elseif (trim($rawVariants) !== '') {
                                        $rawVariants = [$rawVariants];
                                    } else {
                                        $rawVariants = [];
                                    }
                                }

                                if (!is_array($rawVariants)) {
                                    $rawVariants = [];
                                }

                                $variants = [];
                                $itemNotes = [];

                                // Hỗ trợ trường note riêng nếu Controller có trả về
                                $directNote = trim((string) ($item->note ?? ''));

                                if ($directNote !== '') {
                                    $itemNotes[] = $directNote;
                                }

                                // Tách phân loại, topping và ghi chú
                                foreach ($rawVariants as $variant) {
                                    if (is_array($variant)) {
                                        $variantName = $variant['name']
                                            ?? $variant['label']
                                            ?? '';

                                        $variantValue = $variant['value'] ?? '';

                                        if (is_scalar($variantName) && is_scalar($variantValue)) {
                                            $variant = trim((string) $variantName);

                                            if ((string) $variantValue !== '') {
                                                $variant .= ($variant !== '' ? ': ' : '').$variantValue;
                                            }
                                        } else {
                                            continue;
                                        }
                                    }

                                    if (!is_scalar($variant)) continue;

                                    $variant = trim((string) $variant);

                                    if ($variant === '') continue;

                                    // Ghi chú được CartController lưu dưới dạng "Ghi chú: ..."
                                    if (preg_match('/^(ghi\s*chú|note)\s*:\s*(.*)$/isu', $variant, $matches)) {
                                        $noteContent = trim($matches[2]);

                                        if ($noteContent !== '') {
                                            $itemNotes[] = $noteContent;
                                        }
                                    } else {
                                        $variants[] = $variant;
                                    }
                                }

                                $variants = array_values($variants);
                                $itemNotes = array_values(array_unique($itemNotes));
                            @endphp

                            <tr role="row">
                                <td role="cell" class="admin-table-wide od-food-cell">
                                    <div class="od-food">
                                        <!-- ẢNH MÓN ĂN -->
                                        <div class="od-food-image">
                                            <span class="od-image-placeholder">
                                                <i class="fa-solid fa-utensils"></i>
                                            </span>
                                            @if($imageUrl)
                                                <img src="{{ $imageUrl }}"
                                                     alt="{{ $item->name }}"
                                                     loading="lazy"
                                                     onerror="this.hidden=true;">
                                            @endif
                                        </div>

                                        <!-- TÊN VÀ YÊU CẦU MÓN ĂN -->
                                        <div class="od-food-info">
                                            <strong class="od-food-name">
                                                {{ $item->name }}
                                            </strong>

                                            <!-- PHÂN LOẠI / TOPPING -->
                                            @if(count($variants) > 0)
                                                <div class="od-variants">
                                                    <span class="od-variant-label">
                                                        Phân loại / Topping:
                                                    </span>
                                                    <div class="od-variant-list">
                                                        @foreach($variants as $variant)
                                                            <span class="od-variant-item">
                                                                {{ $variant }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            <!-- GHI CHÚ RIÊNG CỦA MÓN -->
                                            @if(count($itemNotes) > 0)
                                                <div class="od-item-note">
                                                    <strong>
                                                        <i class="fa-regular fa-note-sticky"></i>
                                                        Ghi chú:
                                                    </strong>
                                                    <div class="od-note-content">{{ implode("\n", $itemNotes) }}</div>
                                                </div>
                                            @endif

                                        </div>
                                    </div>
                                </td>

                                <!-- SỐ LƯỢNG -->
                                <td role="cell" data-label="Số lượng" class="od-center">
                                    <span class="od-quantity">
                                        ×{{ $item->quantity }}
                                    </span>
                                </td>

                                <!-- ĐƠN GIÁ -->
                                <td role="cell" data-label="Đơn giá" class="od-right">
                                    <span class="od-unit-price">
                                        {{ number_format((int) $item->price, 0, ',', '.') }}đ
                                    </span>
                                </td>

                                <!-- THÀNH TIỀN -->
                                <td role="cell" data-label="Thành tiền" class="od-right">
                                    <strong class="od-line-total">
                                        {{ number_format($lineTotal, 0, ',', '.') }}đ
                                    </strong>
                                </td>
                            </tr>
                        @empty
                            <tr role="row">
                                <td role="cell" colspan="4" class="od-empty">
                                    <i class="fa-solid fa-utensils"></i>
                                    Đơn hàng chưa có món ăn.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- TỔNG THANH TOÁN -->
            <div class="od-total-box">
                <div class="od-total-row">
                    <span>Tổng tiền hàng:</span>
                    <strong>{{ number_format((int) $itemTotal, 0, ',', '.') }}đ</strong>
                </div>
                <div class="od-total-row">
                    <span>Phí vận chuyển:</span>
                    <strong>{{ number_format((int) $order->shipping_fee, 0, ',', '.') }}đ</strong>
                </div>
                <div class="od-total-row od-discount">
                    <span>Giảm giá:</span>
                    <strong>-{{ number_format((int) $order->discount_amount, 0, ',', '.') }}đ</strong>
                </div>
                <div class="od-grand-total">
                    <span>TỔNG THANH TOÁN</span>
                    <strong>{{ number_format((int) $order->total_price, 0, ',', '.') }}đ</strong>
                </div>
            </div>
        </section>

        <!-- THÔNG TIN BÊN PHẢI -->
        <aside class="od-aside">
            <!-- TRẠNG THÁI ĐƠN HÀNG -->
            <section class="od-panel">
                <div class="od-panel-heading">
                    <i class="fa-solid fa-receipt"></i>
                    <h2>THÔNG TIN ĐƠN HÀNG</h2>
                </div>
                <dl class="od-info-list">
                    <div class="od-info-row">
                        <dt>Trạng thái:</dt>
                        <dd>
                            <span class="status-pill {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </dd>
                    </div>
                    <div class="od-info-row">
                        <dt>Ngày đặt:</dt>
                        <dd>
                            {{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') : '—' }}
                        </dd>
                    </div>
                    <div class="od-info-row">
                        <dt>Thanh toán:</dt>
                        <dd>
                            @if((int) $order->method === 2)
                                Chuyển khoản
                            @else
                                Tiền mặt
                            @endif
                        </dd>
                    </div>
                    @if ($order->isBankTransfer())
                        <div class="od-info-row od-info-row-full">
                            <dt>Trạng thái thanh toán:</dt>
                            <dd>
                                <strong class="payment-status-text">{{ $order->paymentStatusLabel() }}</strong>
                                @if ($order->isPaid())
                                    <time class="od-payment-time" datetime="{{ $order->paid_at->toAtomString() }}">
                                        {{ $order->paid_at->format('d/m/Y H:i') }}
                                    </time>
                                    @if ($order->sepay_transaction_id)
                                        <span>SePay · Giao dịch #{{ $order->sepay_transaction_id }}</span>
                                    @endif
                                @elseif ($order->payment_reported_at)
                                    <p>Mã giao dịch khách báo <strong>{{ $order->payment_report_reference }}</strong></p>
                                    <p>Gửi lúc {{ $order->payment_reported_at->format('H:i d/m/Y') }}. Đối chiếu khoản tiền vào trong SePay hoặc ứng dụng ngân hàng.</p>
                                @endif
                            </dd>
                        </div>
                    @endif
                    <div class="od-info-row">
                        <dt>Cập nhật lần cuối:</dt>
                        <dd>
                            {{ $order->updated_at ? \Carbon\Carbon::parse($order->updated_at)->format('d/m/Y H:i') : '—' }}
                        </dd>
                    </div>

                    <!-- GHI CHÚ CHUNG CỦA ĐƠN HÀNG -->
                    <div class="od-info-row od-info-row-full">
                        <dt>Ghi chú chung:</dt>
                        <dd>
                            <div class="od-general-note">{{ $order->note ?: 'Không có ghi chú chung' }}</div>
                        </dd>
                    </div>

                    <!-- CẬP NHẬT TRẠNG THÁI -->
                    <div class="od-info-row od-info-row-full">
                        <dt>Cập nhật trạng thái:</dt>
                        <dd>
                            @if((int) $order->status === \App\Models\Order::STATUS_AWAITING_RECEIPT)
                                <span class="od-status-locked">Đang chờ khách xác nhận đã nhận món.</span>
                            @elseif($isFinalStatus)
                                <span class="od-status-locked">
                                    <i class="fa-solid fa-lock"></i>
                                    Không thể đổi trạng thái
                                </span>
                            @else
                                <form action="{{ route('admin.orders.update-status', $order->id_order) }}"
                                      method="POST"
                                      class="od-status-form"
                                      id="orderStatusForm"
                                      data-current-status="{{ $order->status }}">
                                    @csrf
                                    <input type="hidden" name="expected_status" value="{{ $order->status }}">
                                    <select name="status"
                                            class="od-status-select"
                                            id="orderStatusSelect"
                                            aria-label="Cập nhật trạng thái đơn {{ $orderCode }}">
                                        <option value="{{ $order->status }}" selected>{{ $statusLabel }}</option>
                                        @foreach($allowedStatuses as $statusValue)
                                            <option value="{{ $statusValue }}">
                                                {{ (int) $order->status === \App\Models\Order::STATUS_PENDING && $statusValue === \App\Models\Order::STATUS_PREPARING ? 'Nhận đơn' : $orderStatuses[$statusValue] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="od-save-button">
                                        Lưu
                                    </button>
                                </form>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- XÁC NHẬN THANH TOÁN RIÊNG -->
            <section class="od-panel">
                <div class="od-panel-heading">
                    <i class="fa-solid fa-wallet"></i>
                    <h2>XÁC NHẬN THANH TOÁN</h2>
                </div>
                <div class="od-confirm-payment">
                    <dl class="od-info-list">
                        <div class="od-info-row"><dt>Phương thức:</dt><dd>{{ $isBankTransfer ? 'Chuyển khoản QR' : 'Tiền mặt (COD)' }}</dd></div>
                        <div class="od-info-row"><dt>Số tiền:</dt><dd class="od-highlight">{{ number_format((int) $order->total_price, 0, ',', '.') }}đ</dd></div>
                        <div class="od-info-row"><dt>Trạng thái thanh toán:</dt><dd>{{ $isBankTransfer ? $order->paymentStatusLabel() : ($hasPayment ? 'Đã thanh toán' : ($isCancelled ? 'Đã hủy' : ($isDelivered ? 'Chờ xác nhận thanh toán' : 'Chưa thanh toán'))) }}</dd></div>
                        @if($hasPayment)
                            <div class="od-info-row"><dt>Thời gian thanh toán:</dt><dd>{{ \Carbon\Carbon::parse($order->paid_at)->format('d/m/Y H:i') }}</dd></div>
                        @endif
                        @if(!$isBankTransfer && $hasPayment && $order->payment_confirmed_by)
                            <div class="od-info-row"><dt>Người xác nhận:</dt><dd>{{ \App\Models\User::query()->where('id_user', $order->payment_confirmed_by)->value('name') ?? ('#'.$order->payment_confirmed_by) }}</dd></div>
                        @endif
                    </dl>
                    @if($isCancelled)
                        <div class="od-payment-notice">Đơn đã hủy, không ghi nhận doanh thu.</div>
                    @elseif($isDelivered && $hasPayment)
                        <div class="od-payment-notice is-paid">Đã đủ điều kiện ghi nhận doanh thu.</div>
                    @elseif($canConfirmCod)
                        <div class="od-payment-notice">Khách đã xác nhận nhận món. Chỉ xác nhận sau khi đã nhận đủ tiền mặt.</div>
                        <form method="POST" class="od-cod-confirm-form" action="{{ route('admin.orders.update-status', $order->id_order) }}" onsubmit="if (!window.confirm('Xác nhận đã nhận đủ tiền?')) return false; this.querySelector('button').disabled = true;">
                            @csrf
                            <input type="hidden" name="action" value="confirm_cod_payment">
                            <button type="submit" class="od-cod-confirm-button">Xác nhận đã nhận tiền</button>
                        </form>
                    @elseif($isBankTransfer)
                        <div class="od-payment-notice">{{ $hasPayment ? 'Đã nhận tiền chuyển khoản. Chờ khách xác nhận nhận món để ghi nhận doanh thu.' : 'Chờ hệ thống xác nhận giao dịch chuyển khoản.' }}</div>
                    @else
                        <div class="od-payment-notice">{{ $isDelivered ? 'Chờ Admin hoặc Staff xác nhận đã nhận tiền.' : 'Chờ khách xác nhận đã nhận món.' }}</div>
                    @endif
                </div>
            </section>

            <!-- HOÀN TIỀN -->
            @if($isBankTransfer && ($order->needsRefund() || $order->isRefunded()))
                <section class="od-panel" id="refundPanel">
                    <div class="od-panel-heading">
                        <i class="fa-solid fa-money-bill-transfer"></i>
                        <h2>HOÀN TIỀN</h2>
                    </div>
                    <div class="od-refund-body">
                        <div class="od-refund-summary">
                            <span>{{ $order->isRefunded() ? 'Số tiền đã hoàn' : 'Số tiền cần hoàn' }}</span>
                            <strong>{{ number_format($order->total_price, 0, ',', '.') }}đ</strong>
                        </div>
                        @if($order->isRefunded())
                            <div class="od-payment-notice is-paid"><i class="fa-solid fa-circle-check"></i> Hoàn tiền thành công</div>
                            @if($isRefundAdmin)
                                <p>Mã giao dịch: <strong>{{ $order->refund_reference }}</strong></p>
                                <p>Thời gian xác nhận: {{ $order->refunded_at?->format('d/m/Y H:i') }}</p>
                            @endif
                        @elseif(!$isRefundAdmin)
                            <div class="od-payment-notice">Chờ Admin thực hiện và đối soát hoàn tiền.</div>
                        @else
                            <div class="od-payment-notice">Chờ hoàn tiền · Chỉ xác nhận sau khi đã chuyển khoản cho khách.</div>
                            <p>Admin liên hệ khách và hoàn tiền bên ngoài hệ thống. Nội dung chuyển khoản: <strong>{{ $order->refundMemo() }}</strong>.</p>
                            <h3 style="font-size:var(--ff-font-heading,14px);margin:14px 0 4px">Đối soát giao dịch</h3>
                            <a class="od-refund-link" href="https://my.sepay.vn/" target="_blank" rel="noopener noreferrer">Mở SePay <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                            <form id="refundReconcileForm" method="POST" action="{{ route('admin.orders.confirm-refund', $order) }}" data-expected-amount="{{ (int) $order->total_price }}">
                                @csrf
                                @method('PATCH')
                                <label for="refundReference">Mã giao dịch hoàn tiền (Reference number)</label>
                                <input id="refundReference" name="refund_reference" maxlength="100" value="{{ old('refund_reference') }}" placeholder="Nhập mã tham chiếu trên SePay" required>
                                @error('refund_reference') <p class="od-refund-error" role="alert">{{ $message }}</p> @enderror
                                <label for="refundAmount">Số tiền đã hoàn (VNĐ)</label>
                                <input id="refundAmount" type="number" name="refund_amount" min="1" step="1" value="{{ old('refund_amount') }}" placeholder="Nhập số tiền thực chuyển" required>
                                @error('refund_amount') <p class="od-refund-error" role="alert">{{ $message }}</p> @enderror
                                <label class="od-refund-check"><input type="checkbox" name="recipient_verified" value="1" required> Tôi đã đối chiếu tài khoản nhận tiền với chứng từ ngân hàng.</label>
                                @error('recipient_verified') <p class="od-refund-error" role="alert">{{ $message }}</p> @enderror
                                <p id="refundClientError" class="od-refund-error" role="alert" hidden></p>
                                <button type="submit" class="od-save-button"><i class="fa-solid fa-magnifying-glass"></i> Kiểm tra và xác nhận hoàn tiền</button>
                            </form>
                            <p class="od-refund-hint">Hệ thống kiểm tra giao dịch thực tế trên SePay. Nhập thông tin không đồng nghĩa với đã hoàn tiền.</p>
                        @endif
                    </div>
                </section>
            @endif

            <!-- THÔNG TIN KHÁCH HÀNG -->
            <section class="od-panel">
                <div class="od-panel-heading">
                    <i class="fa-solid fa-user"></i>
                    <h2>THÔNG TIN KHÁCH HÀNG</h2>
                </div>
                <dl class="od-info-list">
                    <div class="od-info-row">
                        <dt>Họ và tên:</dt>
                        <dd>
                            {{ mb_strtoupper($order->customer_name ?? '', 'UTF-8') }}
                        </dd>
                    </div>
                    <div class="od-info-row">
                        <dt>Điện thoại:</dt>
                        <dd class="od-highlight">
                            {{ $order->customer_phone ?: '—' }}
                        </dd>
                    </div>
                    <div class="od-info-row od-info-row-full">
                        <dt>
                            <i class="fa-solid fa-location-dot"></i>
                            Địa chỉ nhận hàng:
                        </dt>
                        <dd>
                            <div class="od-address">
                                {{ $order->customer_address ?: 'Chưa cập nhật địa chỉ' }}
                            </div>
                        </dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
</div>


<template id="orderInvoiceTemplate">
    <main class="invoice">
        <header><h1>FASTFOOD STORE</h1><h2>HÓA ĐƠN ĐƠN HÀNG</h2><p>Mã đơn: #{{ $orderCode }}</p></header>
        <div class="info">
            <div><strong>Ngày đặt:</strong> {{ $order->created_at?->format('d/m/Y H:i') ?? '—' }}</div>
            <div><strong>Ngày in:</strong> <span data-print-time></span></div>
            <div><strong>Khách hàng:</strong> {{ $order->customer_name }}</div>
            <div><strong>Điện thoại:</strong> {{ $order->customer_phone ?: '—' }}</div>
            <div><strong>Địa chỉ:</strong> {{ $order->customer_address ?: '—' }}</div>
            <div><strong>Trạng thái đơn:</strong> {{ $statusLabel }}</div>
            <div><strong>Phương thức:</strong> {{ $isBankTransfer ? 'Chuyển khoản QR' : 'Tiền mặt (COD)' }}</div>
            <div><strong>Thanh toán:</strong> {{ $isBankTransfer ? $order->paymentStatusLabel() : ($hasPayment ? 'Đã thanh toán' : ($isCancelled ? 'Chưa thanh toán – Đã hủy' : 'Chưa thanh toán')) }}</div>
            @if($hasPayment)
                <div><strong>Thời gian thanh toán:</strong> {{ $order->paid_at?->format('d/m/Y H:i') }}</div>
            @endif
        </div>
        <table><thead><tr><th>Món ăn / yêu cầu</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead><tbody data-invoice-items></tbody></table>
        <div class="totals">
            <div><span>Tổng tiền hàng</span><strong>{{ number_format((int) $itemTotal, 0, ',', '.') }}đ</strong></div>
            <div><span>Phí vận chuyển</span><strong>{{ number_format((int) $order->shipping_fee, 0, ',', '.') }}đ</strong></div>
            <div><span>Giảm giá</span><strong>-{{ number_format((int) $order->discount_amount, 0, ',', '.') }}đ</strong></div>
            <div class="grand"><span>Tổng giá trị đơn</span><strong>{{ number_format((int) $order->total_price, 0, ',', '.') }}đ</strong></div>
            @if($order->isRefunded())
                <div><span>Đã hoàn tiền</span><strong>{{ number_format((int) $order->total_price, 0, ',', '.') }}đ</strong></div>
            @elseif($order->needsRefund())
                <div><span>Chờ hoàn tiền</span><strong>{{ number_format((int) $order->total_price, 0, ',', '.') }}đ</strong></div>
            @endif
        </div>
        @if(filled($order->note))<p class="note"><strong>Ghi chú:</strong> {{ $order->note }}</p>@endif
        @if($isCancelled)<p class="notice">ĐƠN ĐÃ HỦY – Không ghi nhận doanh thu.</p>
        @elseif(!$hasPayment)<p class="notice">Đơn chưa được xác nhận thanh toán.</p>@endif
        <footer>Cảm ơn quý khách!<br>Phiếu thông tin đơn hàng, không phải hóa đơn điện tử thuế.</footer>
    </main>
</template>
<div id="invoicePreview" role="dialog" aria-modal="true" aria-label="Xem trước hóa đơn" hidden>
    <div class="invoice-shell">
        <div class="invoice-toolbar">
            <strong>Xem trước hóa đơn</strong>
            <div><button type="button" id="invoicePreviewPrint">In / Lưu PDF</button> <button type="button" id="invoicePreviewClose">Đóng</button></div>
            <small style="width:100%;color:#64748b">Nếu điện thoại không mở hộp thoại in, hãy mở website bằng Chrome hoặc Safari thay vì trình duyệt Messenger.</small>
        </div>
        <div id="invoicePreviewContent"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const printButton = document.getElementById('printOrderInvoice');
        const preview = document.getElementById('invoicePreview');
        const target = document.getElementById('invoicePreviewContent');
        if (!printButton || !preview || !target) return;
        document.body.appendChild(preview);
        let oldOverflow = '';
        function closePreview() {
            preview.hidden = true;
            document.body.classList.remove('invoice-print-active');
            document.body.style.overflow = oldOverflow;
            target.textContent = '';
            printButton.focus();
        }
        printButton.addEventListener('click', function () {
            const content = document.getElementById('orderInvoiceTemplate').content.cloneNode(true);
            content.querySelector('[data-print-time]').textContent = new Date().toLocaleString('vi-VN');
            const tbody = content.querySelector('[data-invoice-items]');
            document.querySelectorAll('.od-items-table tbody tr').forEach(function (sourceRow) {
                const cells = sourceRow.querySelectorAll('td');
                if (cells.length !== 4) return;
                const row = document.createElement('tr');
                const food = cells[0].querySelector('.od-food-info');
                const lines = [food?.querySelector('.od-food-name')?.textContent.trim() || 'Món ăn'];
                const variants = Array.from(food?.querySelectorAll('.od-variant-item') || [], e => e.textContent.trim());
                if (variants.length) lines.push('Phân loại / Topping: ' + variants.join(', '));
                const note = food?.querySelector('.od-note-content')?.textContent.trim();
                if (note) lines.push('Ghi chú: ' + note);
                [lines.join('\n'), ...Array.from(cells).slice(1).map(e => e.textContent.trim())].forEach(function (value) {
                    const td = document.createElement('td'); td.textContent = value; row.appendChild(td);
                });
                tbody.appendChild(row);
            });
            if (!tbody.children.length) { const row = document.createElement('tr'); const td = document.createElement('td'); td.colSpan = 4; td.textContent = 'Không có món ăn.'; row.appendChild(td); tbody.appendChild(row); }
            target.textContent = '';
            target.appendChild(content);
            oldOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            document.body.classList.add('invoice-print-active');
            preview.hidden = false;
            preview.scrollTop = 0;
            document.getElementById('invoicePreviewPrint').focus();
        });
        document.getElementById('invoicePreviewClose').addEventListener('click', closePreview);
        document.getElementById('invoicePreviewPrint').addEventListener('click', function () {
            if (typeof window.print === 'function') window.print();
            else alert('Trình duyệt chưa hỗ trợ in. Hãy mở website bằng Chrome hoặc Safari và thử lại.');
        });
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && !preview.hidden) closePreview();
        });
    });

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('refundReconcileForm');
        if (!form) return;
        const button = form.querySelector('button[type="submit"]');
        const error = document.getElementById('refundClientError');
        form.addEventListener('submit', function(event) {
            error.hidden = true;
            if (button.disabled) { event.preventDefault(); return; }
            if (Number(form.elements.refund_amount.value) !== Number(form.dataset.expectedAmount)) {
                event.preventDefault();
                error.textContent = 'Số tiền đã hoàn phải đúng số tiền cần hoàn của đơn hàng.';
                error.hidden = false;
                return;
            }
            if (!window.confirm('Kiểm tra giao dịch hoàn tiền trên SePay?')) { event.preventDefault(); return; }
            button.disabled = true;
            button.textContent = 'Đang đối soát SePay...';
        });
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) { button.disabled = false; button.textContent = 'Kiểm tra và xác nhận hoàn tiền'; }
        });
    });
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('orderStatusForm');
        const select = document.getElementById('orderStatusSelect');

        if (!form || !select) return;

        form.addEventListener('submit', function (event) {
            const currentStatus = form.dataset.currentStatus;
            const newStatus = select.value;

            if (currentStatus === newStatus) {
                event.preventDefault();

                if (typeof showSiteToast === 'function') {
                    showSiteToast('Trạng thái đơn hàng chưa thay đổi.', 'info');
                } else {
                    alert('Trạng thái đơn hàng chưa thay đổi.');
                }
                return;
            }

            const statusName = select.options[select.selectedIndex].textContent.trim();
            const confirmed = window.confirm(
                'Bạn có chắc chắn muốn chuyển trạng thái đơn hàng thành "' +
                statusName + '" không?'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            const button = form.querySelector('button[type="submit"]');

            if (button) {
                button.disabled = true;
                button.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin"></i> Đang lưu...';
            }
        });
    });
</script>
@endsection
