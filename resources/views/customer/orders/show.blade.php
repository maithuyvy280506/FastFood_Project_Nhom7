@extends('layouts.app')
@section('content')

@php
    $title = 'Chi tiết đơn hàng';
    $orderCode = $order->orderCode();
    $statusColor = $order->statusColor();
    $statusLabel = $order->statusLabel();
    $isCancelled = (string) $order->status === (string) \App\Models\Order::STATUS_CANCELLED;
    $isDelivered = (string) $order->status === (string) \App\Models\Order::STATUS_DELIVERED;
    $paymentConfirmed = $order->isBankTransfer() && $order->isPaid()
        && (int) $order->sepay_transaction_id > 0 && !$isCancelled;
    $canConfirmReceipt = (int) $order->status === \App\Models\Order::STATUS_AWAITING_RECEIPT
        && (!$order->isBankTransfer() || $order->paid_at !== null);
    $isTracking = !$isCancelled && !$isDelivered;
    $shouldTrack = $isTracking || ($isDelivered && !$order->isBankTransfer() && !$order->isPaid())
        || ($order->isBankTransfer() && (!$order->isPaid() || $order->needsRefund()));
    // Thứ tự nghiệp vụ, không dùng giá trị số của status để suy ra tiến trình.
    $progressSteps = [
        \App\Models\Order::STATUS_PENDING => ['Chờ xác nhận', 'fa-clock'],
        \App\Models\Order::STATUS_PREPARING => ['Đang chuẩn bị', 'fa-utensils'],
        \App\Models\Order::STATUS_DELIVERING => ['Đang giao', 'fa-truck'],
        \App\Models\Order::STATUS_AWAITING_RECEIPT => ['Đã giao', 'fa-box'],
        \App\Models\Order::STATUS_DELIVERED => ['Đã nhận món', 'fa-circle-check'],
    ];
    if ($order->isBankTransfer()) {
        $progressSteps = [\App\Models\Order::STATUS_AWAITING_PAYMENT => ['Chờ thanh toán', 'fa-wallet']] + $progressSteps;
    }
    $progressIndex = array_search((int) $order->status, array_keys($progressSteps), true);
    $progressIndex = $progressIndex === false ? -1 : $progressIndex;
    $totalQuantity = $order->details->sum('quantity');
    $subtotal = $order->details->sum(fn($detail) => $detail->price * $detail->quantity);
    $shippingFee = $order->shipping_fee ?? 0;
    $totalPrice = $order->total_price;
    $discountAmount = max(0, $subtotal + $shippingFee - $totalPrice);
@endphp

<style>
    /* ==================== LAYOUT CHUNG ==================== */
    .order-detail-page {
        --primary: #e74c3c;
        --primary-dark: #c0392b;
        --text: #292929;
        --muted: #888;
        --border: #e8e8e8;
        width: 100%;
        max-width: 1150px;
        min-width: 0;
        margin: 20px auto;
        padding: 0 20px 25px;
        color: var(--text);
        box-sizing: border-box;
        container-type: inline-size;
    }
    .order-detail-page * {
        box-sizing: border-box;
    }
    .order-detail-page button,
    .order-detail-page input {
        font-family: inherit;
    }
    .order-detail-page form {
        margin: 0;
    }

    /* ==================== BREADCRUMB ==================== */
    .order-detail-page .order-breadcrumb {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: var(--ff-font-small);
        color: #999;
        margin-bottom: 18px;
    }
    .order-detail-page .order-breadcrumb a {
        color: #777;
        text-decoration: none;
    }
    .order-detail-page .order-breadcrumb a:hover {
        color: var(--primary);
    }
    .order-detail-page .order-breadcrumb i {
        font-size: 9px;
    }
    .order-detail-page .order-breadcrumb span {
        color: var(--primary);
        font-weight: 600;
    }

    /* ==================== TIÊU ĐỀ ==================== */
    .order-detail-page .page-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 22px;
    }
    .order-detail-page .page-title {
        color: var(--primary);
        font-size: var(--ff-font-title);
        font-weight: bold;
        margin: 0 0 6px;
    }
    .order-detail-page .page-description {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.5;
        margin: 0;
    }
    .order-detail-page .heading-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 11px;
        background: #fff0e8;
        color: var(--primary);
        font-size: 24px;
        flex-shrink: 0;
    }

    /* ==================== THÔNG TIN ĐƠN HÀNG ==================== */
    .order-detail-page .order-overview {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 11px;
        padding: 20px;
        margin-bottom: 18px;
        box-shadow: 0 3px 12px rgba(0, 0, 0, .025);
    }
    .order-detail-page .overview-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        flex-wrap: wrap;
    }
    .order-detail-page .order-identification {
        display: flex;
        align-items: center;
        gap: 13px;
    }
    .order-detail-page .order-main-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 10px;
        background: #fff2eb;
        color: var(--primary);
        font-size: 22px;
        flex-shrink: 0;
    }
    .order-detail-page .order-code-label {
        color: #999;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .6px;
        margin-bottom: 4px;
    }
    .order-detail-page .order-code {
        font-size: 23px;
        font-weight: 800;
        margin: 0 0 5px;
        line-height: 1.3;
    }
    .order-detail-page .order-date {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 12px;
        color: #888;
    }

    /* ==================== TRẠNG THÁI ĐƠN HÀNG ==================== */
    .order-detail-page .order-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 13px;
        border-radius: 6px;
        background: #f5f5f5;
        background: color-mix(in srgb, var(--status-color) 10%, white);
        color: var(--status-color);
        font-size: var(--ff-font-badge);
        font-weight: 700;
        white-space: nowrap;
    }
    .order-detail-page .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }
    .order-detail-page .tracking-info {
        display: flex;
        align-items: center;
        gap: 8px;
        border-top: 1px solid #eee;
        margin-top: 17px;
        padding-top: 14px;
        color: #888;
        font-size: var(--ff-font-small);
        line-height: 1.5;
    }
    .order-detail-page .tracking-info i {
        color: var(--primary);
        font-size: 13px;
    }
    .order-detail-page .tracking-info.delivered i {
        color: #198754;
    }
    .order-detail-page .tracking-info.cancelled i {
        color: #c0392b;
    }

    /* ==================== BỐ CỤC HAI CỘT ==================== */
    .order-detail-page .order-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(300px, 35%);
        align-items: start;
        gap: 18px;
    }
    .order-detail-page .order-left,
    .order-detail-page .order-right {
        display: flex;
        flex-direction: column;
        gap: 16px;
        min-width: 0;
    }
    .order-detail-page .detail-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 11px;
        padding: 18px;
        min-width: 0;
        box-shadow: 0 3px 12px rgba(0, 0, 0, .025);
    }
    .order-detail-page .section-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 14px;
        border-bottom: 1px solid #eee;
        margin-bottom: 5px;
    }
    .order-detail-page .section-title {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: var(--ff-font-heading);
        font-weight: 700;
        margin: 0;
    }
    .order-detail-page .section-title i {
        color: var(--primary);
        font-size: 16px;
    }
    .order-detail-page .section-count {
        color: #888;
        font-size: var(--ff-font-small);
        white-space: nowrap;
    }

    /* ==================== DANH SÁCH MÓN ĂN ==================== */
    .order-detail-page .product-item {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 16px 0;
        border-bottom: 1px solid #eee;
    }
    .order-detail-page .product-item:last-child {
        border-bottom: none;
        padding-bottom: 5px;
    }
    .order-detail-page .product-image {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 72px;
        height: 72px;
        border-radius: 9px;
        background: #fff2e9;
        color: var(--primary);
        overflow: hidden;
        flex-shrink: 0;
        font-size: 24px;
    }
    .order-detail-page .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .order-detail-page .product-info {
        flex: 1;
        min-width: 0;
    }
    .order-detail-page .product-name {
        font-size: var(--ff-font-text);
        font-weight: 700;
        color: #333;
        margin: 0 0 5px;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }
    .order-detail-page .product-detail {
        color: #888;
        font-size: var(--ff-font-small);
        line-height: 1.6;
        margin: 3px 0;
        overflow-wrap: anywhere;
    }
    .order-detail-page .product-note {
        white-space: pre-wrap;
    }
    .order-detail-page .product-quantity {
        color: #777;
        font-size: 12px;
        margin-top: 6px;
    }
    .order-detail-page .product-price {
        font-size: var(--ff-font-price);
        font-weight: 700;
        color: var(--text);
        white-space: nowrap;
    }
    .order-detail-page .empty-products {
        padding: 25px 10px;
        text-align: center;
        color: #999;
        font-size: 13px;
    }

    /* ==================== THÔNG TIN GIAO HÀNG ==================== */
    .order-detail-page .customer-info {
        padding-top: 8px;
    }
    .order-detail-page .customer-item {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        padding: 11px 0;
    }
    .order-detail-page .customer-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 33px;
        height: 33px;
        border-radius: 7px;
        background: #f7f7f7;
        color: #888;
        font-size: 13px;
        flex-shrink: 0;
    }
    .order-detail-page .customer-content {
        flex: 1;
        min-width: 0;
    }
    .order-detail-page .customer-label {
        font-size: var(--ff-font-small);
        color: #999;
        margin-bottom: 5px;
    }
    .order-detail-page .customer-value {
        font-size: var(--ff-font-text);
        font-weight: 500;
        color: #333;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }
    .order-detail-page .customer-note {
        white-space: pre-wrap;
    }

    /* ==================== CHI TIẾT THANH TOÁN ==================== */
    .order-detail-page .payment-summary {
        padding-top: 5px;
    }
    .order-detail-page .payment-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: var(--ff-font-text);
        margin: 14px 0;
    }
    .order-detail-page .payment-row span {
        color: #777;
    }
    .order-detail-page .payment-row strong {
        font-weight: 600;
        white-space: nowrap;
    }
    .order-detail-page .discount-row,
    .order-detail-page .discount-row span {
        color: #198754;
    }
    .order-detail-page .payment-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        border-top: 1px dashed #ddd;
        padding-top: 17px;
        margin-top: 17px;
        font-size: 15px;
        font-weight: 700;
    }
    .order-detail-page .payment-total strong {
        color: var(--primary);
        font-size: var(--ff-font-metric);
        font-weight: 800;
        white-space: nowrap;
    }

    /* ==================== PHƯƠNG THỨC THANH TOÁN ==================== */
    .order-detail-page .payment-method {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 17px;
        padding: 12px;
        border-radius: 7px;
        background: #f8f8f8;
    }
    .order-detail-page .payment-method-icon {
        color: var(--primary);
        font-size: 19px;
    }
    .order-detail-page .payment-method-label {
        color: #999;
        font-size: 11px;
        margin-bottom: 4px;
    }
    .order-detail-page .payment-method-value {
        color: #444;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
    }
    .order-detail-page .bank-transfer-payment {
        display: grid;
        gap: 8px;
        margin-top: 12px;
        padding: 14px;
        border: 1px solid var(--border);
        border-radius: 12px;
        font-size: 13px;
        scroll-margin-top: 90px;
    }
    .order-detail-page .bank-transfer-payment img {
        width: min(100%, 210px);
        height: auto;
        padding: 10px;
        background: #fff;
    }
    .order-detail-page .payment-status-success {
        color: #15803d;
    }
    .order-detail-page .bank-transfer-form,
    .order-detail-page .bank-transfer-form label {
        display: grid;
        gap: 6px;
    }
    .order-detail-page .bank-transfer-form input {
        width: 100%;
        padding: 9px 10px;
        border: 1px solid var(--border);
        border-radius: 8px;
    }
    .order-detail-page .bank-transfer-form button {
        justify-self: start;
        border: 0;
        border-radius: 8px;
        padding: 8px 12px;
        background: #b45309;
        color: white;
        cursor: pointer;
    }

    /* ==================== HỖ TRỢ ĐƠN HÀNG ==================== */
    .order-detail-page .support-card {
        display: flex;
        align-items: flex-start;
        gap: 13px;
    }
    .order-detail-page .support-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: 8px;
        background: #fff0e8;
        color: var(--primary);
        font-size: 19px;
    }
    .order-detail-page .support-content {
        flex: 1;
        min-width: 0;
    }
    .order-detail-page .support-title {
        font-size: var(--ff-font-heading);
        font-weight: 700;
        margin: 0 0 6px;
    }
    .order-detail-page .support-description {
        color: #888;
        font-size: 12px;
        line-height: 1.7;
        margin: 0 0 9px;
    }
    .order-detail-page .support-phone {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--primary);
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
    .order-detail-page .support-phone:hover {
        text-decoration: underline;
    }

    /* ==================== HỦY ĐƠN HÀNG ==================== */
    .order-detail-page .cancel-section {
        margin-top: 18px;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }
    .order-detail-page .cancel-description {
        color: #999;
        font-size: 11px;
        line-height: 1.6;
        text-align: center;
        margin: 0 0 10px;
    }
    .order-detail-page .cancel-button {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 11px 14px;
        background: #fff;
        color: var(--primary);
        border: 1px solid #f1aaa0;
        border-radius: 7px;
        font-size: var(--ff-font-control);
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
    }
    .order-detail-page .cancel-button:hover {
        color: #fff;
        background: var(--primary);
        border-color: var(--primary);
    }
    .order-detail-page .cancel-button:disabled {
        opacity: .6;
        cursor: not-allowed;
    }

    /* ==================== HỘP THOẠI XÁC NHẬN HỦY ==================== */
    .order-detail-page .cancel-modal {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(0, 0, 0, .45);
    }
    .order-detail-page .cancel-modal[hidden] {
        display: none !important;
    }
    .order-detail-page .modal-content {
        width: 100%;
        max-width: 390px;
        background: #fff;
        border-radius: 14px;
        padding: 25px;
        text-align: center;
        box-shadow: 0 10px 40px rgba(0, 0, 0, .15);
    }
    .order-detail-page .modal-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 58px;
        height: 58px;
        margin: 0 auto 16px;
        border-radius: 50%;
        background: #fff0e9;
        color: var(--primary);
        font-size: 25px;
    }
    .order-detail-page .modal-title {
        font-size: var(--ff-font-dialog);
        font-weight: 700;
        margin: 0 0 10px;
    }
    .order-detail-page .modal-description {
        color: #888;
        font-size: var(--ff-font-text);
        line-height: 1.7;
        margin: 0 0 22px;
    }
    .order-detail-page .modal-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    .order-detail-page .modal-button {
        padding: 11px 8px;
        border: 1px solid #ddd;
        border-radius: 7px;
        background: #fff;
        color: #555;
        font-size: var(--ff-font-control);
        font-weight: 600;
        cursor: pointer;
    }
    .order-detail-page .modal-button:hover {
        background: #f5f5f5;
    }
    .order-detail-page .modal-button.confirm {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }
    .order-detail-page .modal-button.confirm:hover {
        background: var(--primary-dark);
    }

    .order-detail-page .payment-success-dialog {
        width: min(390px, calc(100% - 32px));
        margin: auto;
        padding: 0;
        border: 0;
        border-radius: 14px;
        color: var(--text);
        box-shadow: 0 10px 40px rgba(0, 0, 0, .15);
    }
    .order-detail-page .payment-success-dialog::backdrop {
        background: rgba(0, 0, 0, .45);
    }
    .order-detail-page .payment-success-dialog .modal-content {
        box-shadow: none;
    }
    .order-detail-page .payment-success-dialog .modal-icon {
        background: #eafaf1;
        color: #15803d;
    }
    .order-detail-page .payment-success-dialog .modal-button {
        display: grid;
        place-items: center;
        min-height: 44px;
        text-decoration: none;
    }
    @media (max-width: 380px) {
        .order-detail-page .payment-success-dialog .modal-actions {
            grid-template-columns: 1fr;
        }
    }

    /* ==================== THÔNG BÁO ==================== */
    .order-detail-page .order-message {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 13px 15px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 13px;
        line-height: 1.6;
    }
    .order-detail-page .order-message.success {
        background: #eafaf1;
        color: #196f3d;
        border: 1px solid #cdebd8;
    }
    .order-detail-page .order-message.error {
        background: #fff0ed;
        color: #c0392b;
        border: 1px solid #f4d0c8;
    }

    /* ==================== NÚT QUAY LẠI ==================== */
    .order-detail-page .back-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--primary);
        font-size: var(--ff-font-control);
        font-weight: 600;
        text-decoration: none;
        margin-top: 20px;
    }
    .order-detail-page .back-button:hover {
        text-decoration: underline;
    }

    /* ==================== RESPONSIVE ==================== */
    @container (max-width: 780px) {
        .order-detail-page .order-layout {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    @container (max-width: 450px) {
        .order-detail-page .detail-card,
        .order-detail-page .order-overview {
            padding: 14px;
        }
        .order-detail-page .product-item {
            display: grid;
            grid-template-columns: 55px minmax(0, 1fr);
            align-items: start;
            gap: 6px 10px;
        }
        .order-detail-page .product-image {
            width: 55px;
            height: 55px;
        }
        .order-detail-page .product-name {
            font-size: var(--ff-font-text);
        }
        .order-detail-page .product-price {
            grid-column: 2;
            font-size: var(--ff-font-price);
            white-space: normal;
        }
        .order-detail-page .product-detail {
            font-size: var(--ff-font-small);
        }
        .order-detail-page .payment-total strong {
            font-size: var(--ff-font-metric);
        }
        .order-detail-page .section-title {
            font-size: var(--ff-font-heading);
        }
    }
    @media (max-width: 780px) {
        .order-detail-page .bank-transfer-payment:has(> img) {
            width: min(100%, 400px);
            margin-inline: auto;
            grid-template-columns: minmax(0, 1fr);
            text-align: center;
            overflow-wrap: anywhere;
        }
        .order-detail-page .bank-transfer-payment > img {
            justify-self: center;
        }
        .order-detail-page .bank-transfer-payment:has(> img) details > :not(summary) {
            text-align: start;
        }
    }
    @media (max-width: 600px) {
        .order-detail-page {
            margin: 4px auto 12px;
            padding: 0;
        }
        .order-detail-page .page-title {
            font-size: var(--ff-font-title);
        }
        .order-detail-page .bank-transfer-payment {
            scroll-margin-top: 0;
        }
        .order-detail-page :is(.cancel-button, .back-button, .bank-transfer-form input, .bank-transfer-form button) {
            min-height: 44px;
        }
        .order-detail-page .cancel-modal {
            padding: 12px;
        }
        .order-detail-page .modal-content {
            max-height: 100%;
            overflow-y: auto;
        }
    }
    .order-detail-page .receipt-confirmation { margin-top: 16px; padding: 14px; border: 1px solid var(--border); border-radius: 8px; }
    .order-detail-page .receipt-confirmation p { margin: 0 0 10px; font-size: var(--ff-font-text,13px); }
    .order-detail-page .receipt-confirmation button { width: 100%; min-height: 44px; border: 0; border-radius: 7px; background: var(--primary); color: white; font-weight: 600; cursor: pointer; font-size: var(--ff-font-control,12px); }
    .order-detail-page .receipt-confirmation button:disabled { opacity: .6; cursor: not-allowed; }

    .order-detail-page .order-progress { margin-top:18px; padding:16px 12px; background:#fffbf7; border:1px solid #f0e7df; border-radius:9px; }
    .order-detail-page .order-progress h3 { margin:0 0 18px; font-size:var(--ff-font-heading,14px); display:flex; align-items:center; gap:8px; }
    .order-detail-page .order-progress h3 i { color:var(--primary); }
    .order-detail-page .progress-steps { display:grid; grid-template-columns:repeat(var(--step-count),minmax(0,1fr)); list-style:none; padding:0; margin:0; }
    .order-detail-page .progress-step { position:relative; text-align:center; min-width:0; padding:0 4px; color:#94a3b8; }
    .order-detail-page .progress-step:not(:last-child)::after { content:''; position:absolute; top:17px; left:calc(50% + 21px); width:calc(100% - 42px); height:2px; background:#dce1e7; }
    .order-detail-page .progress-step.is-done::after { background:#198754; }
    .order-detail-page .progress-icon { display:grid; place-items:center; width:36px; height:36px; margin:0 auto 9px; border-radius:50%; background:#e9edf1; color:#94a3b8; font-size:15px; }
    .order-detail-page .progress-step.is-done .progress-icon { background:#198754; color:white; }
    .order-detail-page .progress-step.is-current .progress-icon { background:var(--primary); color:white; box-shadow:0 0 0 4px #fbe4db; }
    .order-detail-page .progress-step.is-current:last-child .progress-icon { background:#198754; box-shadow:0 0 0 4px #d9eee2; }
    .order-detail-page .progress-label { display:block; font-size:var(--ff-font-small,12px); font-weight:700; color:var(--text); overflow-wrap:anywhere; }
    .order-detail-page .progress-meta { display:block; font-size:11px; line-height:1.5; margin-top:5px; overflow-wrap:anywhere; }
    .order-detail-page .progress-step.is-current .progress-meta { color:var(--primary); }
    .order-detail-page .progress-step.is-done .progress-meta { color:#198754; }
    .order-detail-page .progress-cancelled { color:#c0392b; font-size:var(--ff-font-text,13px); }
    .order-detail-page .progress-refresh { margin:14px 0 0; font-size:11px; color:#888; text-align:center; }
    @container (max-width:520px) {
        .order-detail-page .progress-steps { grid-template-columns:minmax(0,1fr); gap:0; }
        .order-detail-page .progress-step { display:grid; grid-template-columns:36px minmax(0,1fr); column-gap:12px; text-align:left; padding:0 0 16px; }
        .order-detail-page .progress-step:last-child { padding-bottom:0; }
        .order-detail-page .progress-icon { grid-row:1/3; margin:0; }
        .order-detail-page .progress-step:not(:last-child)::after { top:39px; left:17px; width:2px; height:calc(100% - 42px); }
        .order-detail-page .progress-meta { margin-top:2px; }
    }
</style>

<div class="order-detail-page">
    {{-- ==================== BREADCRUMB ==================== --}}
    <nav class="order-breadcrumb" aria-label="Đường dẫn trang">
        <a href="{{ url('/foods') }}">Trang chủ</a>
        <i class="fa-solid fa-chevron-right"></i>
        <a href="{{ route('customer.orders.index') }}">Lịch sử đơn hàng</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span>{{ $orderCode }}</span>
    </nav>

    {{-- ==================== TIÊU ĐỀ ==================== --}}
    <div class="page-heading">
        <div>
            <h1 class="page-title">CHI TIẾT ĐƠN HÀNG </h1>
        </div>
    </div>

    {{-- ==================== THÔNG BÁO ==================== --}}
    @if (session('success'))
        <div class="order-message success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="order-message error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            {{ session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="order-message error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ==================== THÔNG TIN ĐƠN HÀNG ==================== --}}
    <section class="order-overview" id="orderOverview"
             data-version="{{ $order->trackingVersion() }}"
             data-track="{{ $shouldTrack ? '1' : '0' }}">
        <div class="overview-header">
            <div class="order-identification">
                <div class="order-main-icon">
                    <i class="fa-solid fa-bag-shopping"></i>
                </div>
                <div>
                    <div class="order-code-label">MÃ ĐƠN HÀNG</div>
                    <h2 class="order-code">#{{ $orderCode }}</h2>
                    <div class="order-date">
                        <i class="fa-regular fa-clock"></i>
                        {{ $order->created_at?->format('d/m/Y · H:i') ?? 'Không xác định' }}
                    </div>
                </div>
            </div>
            <span id="orderStatus"
                  class="order-status"
                  data-status-url="{{ route('customer.orders.status', $order, absolute: false) }}"
                  style="--status-color: {{ $statusColor }};">
                <span class="status-dot"></span>
                <span id="orderStatusLabel">{{ $statusLabel }}</span>
            </span>
        </div>
        <section class="order-progress" aria-label="Tiến trình đơn hàng">
            <h3><i class="fa-solid fa-route" aria-hidden="true"></i> Tiến trình đơn hàng</h3>
            @if ($isCancelled)
                <div class="progress-cancelled"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i> Đơn hàng đã hủy.</div>
            @else
                <ol class="progress-steps" style="--step-count: {{ count($progressSteps) }};">
                    @foreach ($progressSteps as $stepStatus => [$stepLabel, $stepIcon])
                        @php
                            $stepDone = $loop->index < $progressIndex || ($isDelivered && $loop->index === $progressIndex);
                            $stepCurrent = $loop->index === $progressIndex;
                        @endphp
                        <li class="progress-step {{ $stepDone ? 'is-done' : '' }} {{ $stepCurrent ? 'is-current' : '' }}" @if($stepCurrent) aria-current="step" @endif>
                            <span class="progress-icon"><i class="fa-solid {{ $stepDone ? 'fa-check' : $stepIcon }}" aria-hidden="true"></i></span>
                            <span class="progress-label">{{ $stepLabel }}</span>
                            <span class="progress-meta">
                                @if ($stepCurrent && $isDelivered) Đã hoàn tất
                                @elseif ($stepCurrent && $canConfirmReceipt) Chờ bạn xác nhận
                                @elseif ($stepCurrent) Đang xử lý
                                @elseif ($stepDone) Đã xử lý
                                @else Chưa đến bước này
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
            @if ($shouldTrack)
                <p class="progress-refresh" id="trackingMessage" role="status">Trạng thái tự cập nhật mỗi 1 giây.</p>
            @endif
        </section>
        @if ($isDelivered)
            <div class="tracking-info delivered">
                <i class="fa-solid fa-circle-check"></i>
                Bạn đã xác nhận nhận món thành công.
            </div>
        @elseif ((int) $order->status === \App\Models\Order::STATUS_AWAITING_RECEIPT)
            <div class="tracking-info"><i class="fa-solid fa-truck"></i> Cửa hàng đã giao món, đang chờ bạn xác nhận.</div>
            @if ($canConfirmReceipt)
                <div class="receipt-confirmation">
                    <p>Chỉ xác nhận khi bạn thực sự đã nhận đầy đủ món ăn.</p>
                    <form id="confirmReceiptForm" method="POST" action="{{ route('customer.orders.confirm-receipt', $order) }}">
                        @csrf
                        <button type="submit">Xác nhận đã nhận món</button>
                    </form>
                </div>
            @endif
        @elseif ($isCancelled)
            <div class="tracking-info cancelled">
                <i class="fa-solid fa-circle-xmark"></i>
                Đơn hàng này đã được hủy.
            </div>
        @endif
    </section>

    <div class="order-layout">
        {{-- ==================== CỘT BÊN TRÁI ==================== --}}
        <div class="order-left">

            {{-- Danh sách món ăn --}}
            <section class="detail-card">
                <div class="section-heading">
                    <h3 class="section-title">
                        <i class="fa-solid fa-bag-shopping"></i>
                        Món đã đặt
                    </h3>
                    <span class="section-count">
                        {{ $totalQuantity }} món
                    </span>
                </div>
                @forelse ($order->details as $detail)
                    @php
                        $variants = $detail->variants_selected ?? [];
                        if (is_string($variants)) {
                            $variants = json_decode($variants, true) ?? [$variants];
                        }
                        if ($variants instanceof \Illuminate\Support\Collection) {
                            $variants = $variants->toArray();
                        }
                        $variants = is_array($variants) ? $variants : [];
                        $toppingList = [];
                        $optionList = [];
                        $noteList = [];
                        foreach ($variants as $variant) {
                            $variantName = is_array($variant)
                                ? ($variant['name'] ?? '')
                                : $variant;
                            if (!is_string($variantName) || trim($variantName) === '') {
                                continue;
                            }
                            $variantName = trim($variantName);
                            $lowerName = mb_strtolower($variantName, 'UTF-8');
                            if (\Illuminate\Support\Str::startsWith($lowerName, 'ghi chú:')) {
                                $noteList[] = trim(\Illuminate\Support\Str::after($variantName, ':'));
                                continue;
                            }
                            if (\Illuminate\Support\Str::contains($lowerName, [
                                'thêm', 'topping', 'trân châu', 'thạch'
                            ])) {
                                $toppingList[] = $variantName;
                            } else {
                                $optionList[] = $variantName;
                            }
                        }
                        $toppingText = implode(', ', array_unique($toppingList));
                        $optionText = implode(', ', array_unique($optionList));
                        $itemNote = $detail->note ?: implode(', ', array_unique($noteList));
                        $itemTotal = $detail->price * $detail->quantity;
                        $productImage = $detail->product?->imageUrl();
                    @endphp
                    <div class="product-item">
                        <div class="product-image">
                            @if ($productImage)
                                <img src="{{ $productImage }}"
                                     alt="{{ $detail->product?->name ?? 'Món ăn' }}"
                                     loading="lazy">
                            @else
                                <i class="fa-solid fa-utensils"></i>
                            @endif
                        </div>
                        <div class="product-info">
                            <h4 class="product-name">
                                {{ $detail->product?->name ?? 'Món ăn không còn trong thực đơn' }}
                            </h4>
                            @if (filled($toppingText))
                                <div class="product-detail">
                                    Topping: {{ $toppingText }}
                                </div>
                            @endif
                            @if (filled($optionText))
                                <div class="product-detail">
                                    Tùy chọn: {{ $optionText }}
                                </div>
                            @endif
                            @if (filled($itemNote))
                                <div class="product-detail product-note">Ghi chú: {{ $itemNote }}</div>
                            @endif
                            <div class="product-quantity">
                                SL: {{ $detail->quantity }}
                                × {{ number_format($detail->price, 0, ',', '.') }}đ
                            </div>
                        </div>
                        <div class="product-price">
                            {{ number_format($itemTotal, 0, ',', '.') }}đ
                        </div>
                    </div>
                @empty
                    <div class="empty-products">
                        Không có thông tin món ăn.
                    </div>
                @endforelse
            </section>
        </div>

        {{-- ==================== CỘT BÊN PHẢI ==================== --}}
        <div class="order-right">

            {{-- Thông tin giao hàng --}}
            <section class="detail-card">
                <div class="section-heading">
                    <h3 class="section-title">
                        <i class="fa-solid fa-location-dot"></i>
                        Thông tin giao hàng
                    </h3>
                </div>
                <div class="customer-info">
                    <div class="customer-item">
                        <div class="customer-icon">
                            <i class="fa-regular fa-user"></i>
                        </div>
                        <div class="customer-content">
                            <div class="customer-label">Người nhận</div>
                            <div class="customer-value">
                                {{ $order->customer_name }}
                            </div>
                        </div>
                    </div>
                    <div class="customer-item">
                        <div class="customer-icon">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div class="customer-content">
                            <div class="customer-label">Số điện thoại</div>
                            <div class="customer-value">
                                {{ $order->customer_phone }}
                            </div>
                        </div>
                    </div>
                    <div class="customer-item">
                        <div class="customer-icon">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <div class="customer-content">
                            <div class="customer-label">Địa chỉ giao hàng</div>
                            <div class="customer-value">
                                {{ $order->customer_address }}
                            </div>
                        </div>
                    </div>
                    @if (filled($order->note ?? null))
                        <div class="customer-item">
                            <div class="customer-icon">
                                <i class="fa-regular fa-note-sticky"></i>
                            </div>
                            <div class="customer-content">
                                <div class="customer-label">Ghi chú đơn hàng</div>
                                <div class="customer-value customer-note">{{ $order->note }}</div>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Chi tiết thanh toán --}}
            <section class="detail-card" id="orderPaymentState">
                <div class="section-heading">
                    <h3 class="section-title">
                        <i class="fa-solid fa-wallet"></i>
                        Chi tiết thanh toán
                    </h3>
                </div>
                <div class="payment-summary">
                    <div class="payment-row">
                        <span>Tạm tính</span>
                        <strong>{{ number_format($subtotal, 0, ',', '.') }}đ</strong>
                    </div>
                    <div class="payment-row">
                        <span>Phí giao hàng</span>
                        <strong>{{ number_format($shippingFee, 0, ',', '.') }}đ</strong>
                    </div>
                    <div class="payment-row discount-row">
                        <span>Giảm giá</span>
                        <strong>
                            {{ $discountAmount > 0 ? '-' : '' }}{{ number_format($discountAmount, 0, ',', '.') }}đ
                        </strong>
                    </div>
                    <div class="payment-total">
                        <span>Tổng thanh toán</span>
                        <strong>{{ number_format($totalPrice, 0, ',', '.') }}đ</strong>
                    </div>
                </div>

                {{-- Phương thức thanh toán --}}
                @if (in_array((string) ($order->method ?? ''), ['1', '2'], true))
                    <div class="payment-method">
                        <div class="payment-method-icon">
                            @if ((string) $order->method === '1')
                                <i class="fa-solid fa-money-bill-wave"></i>
                            @else
                                <i class="fa-solid fa-building-columns"></i>
                            @endif
                        </div>
                        <div>
                            <div class="payment-method-label">
                                Phương thức thanh toán
                            </div>
                            <div class="payment-method-value">
                                {{ (string) $order->method === '1' ? 'Tiền mặt khi nhận hàng' : 'Chuyển khoản ngân hàng' }}
                            </div>
                        </div>
                    </div>
                @endif

                @if ($order->isBankTransfer())
                    <div class="bank-transfer-payment" id="bankTransferPayment">
                        <strong role="status" @class(['payment-status-text', 'payment-status-success' => ($order->isPaid() && ! $isCancelled) || $order->isRefunded()])>
                            {{ $paymentConfirmed ? 'Thanh toán thành công' : $order->paymentStatusLabel() }}
                        </strong>
                        @if ($order->needsRefund())
                            <p>Số tiền hoàn <strong>{{ number_format($totalPrice, 0, ',', '.') }}đ</strong></p>
                            @if ($order->refund_account === null)
                                <p>Nhập tài khoản đã dùng để chuyển khoản để cửa hàng đối chiếu và hoàn tiền.</p>
                                <form class="bank-transfer-form" method="POST" action="{{ route('customer.orders.refund-account', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label>Ngân hàng <input name="bank" maxlength="100" required></label>
                                    @error('bank') <p role="alert">{{ $message }}</p> @enderror
                                    <label>Số tài khoản <input name="account_number" minlength="3" maxlength="34" required></label>
                                    @error('account_number') <p role="alert">{{ $message }}</p> @enderror
                                    <label>Chủ tài khoản <input name="account_holder" maxlength="100" required></label>
                                    @error('account_holder') <p role="alert">{{ $message }}</p> @enderror
                                    <button type="submit">Gửi tài khoản nhận hoàn tiền</button>
                                </form>
                            @else
                                <p>Cửa hàng đã nhận thông tin tài khoản hoàn tiền. Đang chờ Admin chuyển khoản và đối soát giao dịch tiền ra trên SePay.</p>
                            @endif
                        @elseif ($order->isRefunded())
                            <p>Đã hoàn <strong>{{ number_format($totalPrice, 0, ',', '.') }}đ</strong></p>
                            <p>Mã giao dịch hoàn tiền: <strong>{{ $order->refund_reference }}</strong></p>
                            <p>Đối soát lúc: {{ $order->refunded_at?->format('d/m/Y H:i') }}</p>
                        @elseif ($order->payment_reported_at)
                            <p>Cửa hàng đang tra soát khoản chuyển. Vui lòng chờ kết quả trước khi chuyển lại.</p>
                        @elseif ($bankTransfer)
                            <p>Quét mã VietQR bằng ứng dụng ngân hàng và xác nhận chuyển khoản.</p>
                            <img src="{{ $bankTransfer['qrUrl'] }}" width="210" height="210"
                                 alt="Mã VietQR chuyển khoản cho đơn {{ $orderCode }}" referrerpolicy="no-referrer">
                            <p>Số tiền chuyển khoản <strong>{{ number_format($totalPrice, 0, ',', '.') }}đ</strong></p>
                            <p>Ngân hàng <strong>{{ $bankTransfer['bank'] }}</strong></p>
                            <p>Số tài khoản <strong>{{ $bankTransfer['accountNumber'] }}</strong></p>
                            @if ($bankTransfer['accountName'] !== '')
                                <p>Chủ tài khoản <strong>{{ $bankTransfer['accountName'] }}</strong></p>
                            @endif
                            <p>Nội dung chuyển khoản <strong>{{ $bankTransfer['content'] }}</strong></p>
                            <p>Trang này tự cập nhật khi giao dịch được xác nhận.</p>
                        @elseif ($order->canPayByBankTransfer() && $totalPrice > 0)
                            <p>Chưa thể hiển thị mã VietQR. Vui lòng liên hệ cửa hàng để thanh toán.</p>
                        @endif
                        @if ($order->canReportPayment())
                            <details @if ($order->payment_reported_at || $errors->has('payment_report_reference')) open @endif>
                                <summary>Tài khoản đã bị trừ tiền?</summary>
                                <p>Hãy giữ biên lai và liên hệ ngân hàng chuyển tiền để tra soát. Vui lòng chờ kết quả trước khi chuyển lại.</p>
                                <p>Ngân hàng xử lý khoản chuyển chưa ghi có. Nếu tiền vào tài khoản cửa hàng sau khi đơn bị hủy, cửa hàng hoàn toàn bộ số tiền đã nhận về tài khoản của bạn.</p>
                                @if ($order->payment_reported_at)
                                    <p>Cửa hàng đã tiếp nhận yêu cầu tra soát của bạn.</p>
                                @else
                                    <form class="bank-transfer-form" method="POST" action="{{ route('customer.orders.payment-report', $order) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label>Mã giao dịch trên biên lai <input name="payment_report_reference" maxlength="100" required></label>
                                        @error('payment_report_reference') <p role="alert">{{ $message }}</p> @enderror
                                        <button type="submit">Gửi yêu cầu tra soát</button>
                                    </form>
                                @endif
                            </details>
                        @endif
                    </div>
                @endif

                @if (!$order->isBankTransfer())
                    <div class="bank-transfer-payment">
                        <strong>{{ $order->paymentStatusLabel() }}</strong>
                        @if ($isDelivered && !$order->isPaid())
                            <p>Đã nhận món. Chờ cửa hàng xác nhận đã nhận tiền mặt.</p>
                        @endif
                    </div>
                @endif
                {{-- Hủy đơn hàng --}}
                @if ($order->canBeCancelled())
                    <div class="cancel-section">
                        <p class="cancel-description">
                            Bạn có thể hủy đơn hàng khi đơn vẫn đủ điều kiện hủy.
                        </p>
                        <form id="cancelOrderForm"
                              method="POST"
                              action="{{ route('customer.orders.cancel', $order) }}">
                            @csrf
                            <button type="button"
                                    class="cancel-button"
                                    id="openCancelModal">
                                <i class="fa-solid fa-xmark"></i>
                                Hủy đơn hàng
                            </button>
                        </form>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <a href="{{ route('customer.orders.index') }}" class="back-button">
        <i class="fa-solid fa-arrow-left"></i>
        Quay lại lịch sử đơn hàng
    </a>

    @if ($paymentConfirmed)
        <dialog id="paymentSuccessDialog"
                class="payment-success-dialog"
                aria-labelledby="paymentSuccessTitle"
                aria-describedby="paymentSuccessDescription"
                data-order-id="{{ $order->getKey() }}">
            <div class="modal-content">
                <div class="modal-icon" aria-hidden="true">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h2 class="modal-title" id="paymentSuccessTitle">Thanh toán thành công</h2>
                <p class="modal-description" id="paymentSuccessDescription">
                    Đã nhận <strong>{{ number_format($totalPrice, 0, ',', '.') }}đ</strong>
                    cho đơn hàng <strong>#{{ $orderCode }}</strong>.
                </p>
                <div class="modal-actions">
                    <a href="{{ route('customer.orders.index') }}" class="modal-button" autofocus>Xem lịch sử đơn hàng</a>
                    <a href="{{ url('/foods') }}" class="modal-button confirm">Về trang chủ</a>
                </div>
            </div>
        </dialog>
    @endif

    {{-- ==================== HỘP THOẠI HỦY ĐƠN ==================== --}}
    @if ($order->canBeCancelled())
        <div class="cancel-modal"
             id="cancelOrderModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="cancelModalTitle"
             hidden>
            <div class="modal-content">
                <div class="modal-icon">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <h3 class="modal-title" id="cancelModalTitle">
                    Hủy đơn hàng?
                </h3>
                <p class="modal-description">
                    Bạn có chắc chắn muốn hủy đơn hàng
                    <strong>#{{ $orderCode }}</strong> không?
                    Đơn hàng đã hủy sẽ không thể tiếp tục giao.
                </p>
                <div class="modal-actions">
                    <button type="button"
                            class="modal-button"
                            id="closeCancelModal">
                        Giữ đơn hàng
                    </button>
                    <button type="button"
                            class="modal-button confirm"
                            id="confirmCancelOrder">
                        Xác nhận hủy
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const statusUrl = document.getElementById('orderStatus').dataset.statusUrl;
        const orderUrl = @js(route('customer.orders.show', $order, absolute: false));
        const cancelModal = document.getElementById('cancelOrderModal');
        const closeCancelButton = document.getElementById('closeCancelModal');
        const confirmCancelButton = document.getElementById('confirmCancelOrder');
        let isCancelling = false;
        let paymentDialogShown = false;
        let request;
        let trackingTimer;

        function showPaymentSuccess() {
            const dialog = document.getElementById('paymentSuccessDialog');
            if (paymentDialogShown || typeof dialog?.showModal !== 'function') return;

            const storageKey = 'order-payment-success:' + dialog.dataset.orderId;
            try {
                if (sessionStorage.getItem(storageKey) === '1') return;
            } catch {
                // The in-memory flag also covers repeated updates on this page.
            }

            dialog.showModal();
            paymentDialogShown = true;
            try {
                sessionStorage.setItem(storageKey, '1');
            } catch {
                // Storage can be unavailable in the browser.
            }
        }

        function closeCancelModal() {
            if (!cancelModal || isCancelling) return;
            cancelModal.hidden = true;
            document.getElementById('openCancelModal')?.focus();
        }

        document.addEventListener('click', function (event) {
            const dialog = document.getElementById('paymentSuccessDialog');
            if (event.target === dialog) dialog.close();

            if (event.target.closest('#openCancelModal') && cancelModal && !isCancelling) {
                cancelModal.hidden = false;
                closeCancelButton?.focus();
            }
        });

        closeCancelButton?.addEventListener('click', closeCancelModal);
        cancelModal?.addEventListener('click', function (event) {
            if (event.target === cancelModal) closeCancelModal();
        });
        confirmCancelButton?.addEventListener('click', function () {
            if (!isCancelling) document.getElementById('cancelOrderForm')?.requestSubmit();
        });

        document.addEventListener('keydown', function (event) {
            if (!cancelModal || cancelModal.hidden) return;
            if (event.key === 'Escape') closeCancelModal();
            if (event.key === 'Tab' && !isCancelling) {
                if (event.shiftKey && document.activeElement === closeCancelButton) {
                    event.preventDefault();
                    confirmCancelButton.focus();
                } else if (!event.shiftKey && document.activeElement === confirmCancelButton) {
                    event.preventDefault();
                    closeCancelButton.focus();
                }
            }
        });

        document.addEventListener('submit', function (event) {
            if (event.target.id === 'confirmReceiptForm') {
                const button = event.target.querySelector('button[type="submit"]');
                if (button.disabled || !window.confirm('Bạn xác nhận đã nhận đầy đủ món ăn?')) {
                    event.preventDefault();
                    return;
                }
                button.disabled = true;
                button.textContent = 'Đang xác nhận...';
            }

            if (event.target.id === 'cancelOrderForm') {
                if (isCancelling) {
                    event.preventDefault();
                    return;
                }
                isCancelling = true;
                confirmCancelButton.disabled = true;
                confirmCancelButton.textContent = 'Đang hủy...';
                closeCancelButton.disabled = true;
                document.getElementById('openCancelModal').disabled = true;
            }
        });

        function orderActionInProgress() {
            return isCancelling || document.querySelector('#confirmReceiptForm button:disabled');
        }

        async function refreshOrder(options) {
            const response = await fetch(orderUrl, options);
            if (!response.ok || response.redirected) throw new Error('Order unavailable');

            const nextPage = new DOMParser().parseFromString(await response.text(), 'text/html');
            const overview = nextPage.getElementById('orderOverview');
            const payment = nextPage.getElementById('orderPaymentState');
            if (!overview || !payment) throw new Error('Invalid order view');
            if (document.hidden || orderActionInProgress()) return;

            document.getElementById('orderOverview').replaceWith(overview);
            document.getElementById('orderPaymentState').replaceWith(payment);
            if (cancelModal && !document.getElementById('openCancelModal')) cancelModal.hidden = true;

            const currentDialog = document.getElementById('paymentSuccessDialog');
            const nextDialog = nextPage.getElementById('paymentSuccessDialog');
            if (!nextDialog) currentDialog?.remove();
            if (nextDialog && !currentDialog) document.querySelector('.order-detail-page').append(nextDialog);
            showPaymentSuccess();
        }

        async function checkOrderStatus() {
            clearTimeout(trackingTimer);
            if (request || document.hidden || orderActionInProgress()) return;

            request = new AbortController();
            const timeout = setTimeout(() => request.abort(), 8000);
            const options = {cache: 'no-store', signal: request.signal};
            let keepChecking = true;

            try {
                const response = await fetch(statusUrl, {...options, headers: {Accept: 'application/json'}});
                if (response.redirected || [401, 403, 404].includes(response.status)) {
                    keepChecking = false;
                    throw new Error('Order unavailable');
                }
                if (!response.ok) throw new Error('Status unavailable');

                const data = await response.json();
                if (typeof data.version !== 'string') throw new Error('Invalid order status');
                if (data.version !== document.getElementById('orderOverview').dataset.version) {
                    if (!document.hidden && !orderActionInProgress()) await refreshOrder(options);
                } else {
                    const message = document.getElementById('trackingMessage');
                    if (message) message.textContent = 'Trạng thái tự cập nhật mỗi 1 giây.';
                }
            } catch {
                const message = document.getElementById('trackingMessage');
                if (!document.hidden && message) {
                    message.textContent = keepChecking
                        ? 'Tạm thời chưa thể cập nhật trạng thái. Hệ thống sẽ thử lại.'
                        : 'Phiên xem đơn đã kết thúc. Mở lại đơn từ lịch sử đơn hàng.';
                }
            } finally {
                clearTimeout(timeout);
                request = undefined;
                if (keepChecking && !document.hidden && document.getElementById('orderOverview').dataset.track === '1') {
                    trackingTimer = setTimeout(checkOrderStatus, 1000);
                }
            }
        }

        function pauseTracking() {
            clearTimeout(trackingTimer);
            request?.abort();
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) pauseTracking();
            else checkOrderStatus();
        });

        window.addEventListener('pagehide', function () {
            pauseTracking();
            document.getElementById('paymentSuccessDialog')?.close();
        });

        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) return;
            isCancelling = false;
            if (cancelModal) {
                cancelModal.hidden = true;
                confirmCancelButton.disabled = false;
                confirmCancelButton.textContent = 'Xác nhận hủy';
                closeCancelButton.disabled = false;
                const openCancelButton = document.getElementById('openCancelModal');
                if (openCancelButton) openCancelButton.disabled = false;
            }
            const receiptButton = document.querySelector('#confirmReceiptForm button');
            if (receiptButton) {
                receiptButton.disabled = false;
                receiptButton.textContent = 'Xác nhận đã nhận món';
            }
            checkOrderStatus();
        });

        showPaymentSuccess();
        if (document.getElementById('orderOverview').dataset.track === '1') checkOrderStatus();
    });
</script>

@endsection
