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
        font-size: 22px;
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
        font-size: 13px;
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
        font-size: 17px;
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
        font-size: 13px;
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
        font-size: 13px;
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
        font-size: 13px;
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
        font-size: 12px;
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
        font-size: 13px;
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
        font-size: 12px;
        font-weight: 500;
    }
    .pm-price {
        color: var(--pm-primary);
        font-size: 15px;
        font-weight: 700;
        white-space: nowrap;
    }
    .pm-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 11px;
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
        font-size: 13px;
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
        font-size: 12px;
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
        font-size: 21px;
        font-weight: 700;
    }
    .pm-modal-description {
        margin: 0 0 18px;
        font-size: 13px;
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
        font-size: 13px;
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
    @media (max-width: 768px) {
        .pm-header, .pm-panel-heading {
            padding: 17px;
        }
        .pm-header h1 {
            font-size: 19px;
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
    @media (max-width: 480px) {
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
</style>

<div class="admin-page pm-page">
    @include('admin.partials.food-management-tabs', ['activeTab' => 'products'])

    <!-- TIÊU ĐỀ -->
    <div class="pm-header">
        <h1>QUẢN LÝ MÓN ĂN</h1>
        @if ((int) session('user_role', 0) === 1)
            @if ((int) session('user_role', 0) === 1)
                <a href="{{ route('admin.products.create') }}" class="pm-add-button">
                    <i class="fa-solid fa-plus"></i> Thêm món ăn
                </a>
            @endif
        @endif
    </div>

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
        <div class="pm-panel-heading">
            <h2>Danh sách món ăn</h2>
            <span class="pm-total-count">
                <i class="fa-solid fa-utensils"></i>
                {{ $products->total() }} món ăn
            </span>
        </div>

        <!-- BỘ LỌC -->
        <form action="{{ route('admin.products.index') }}" method="GET" class="pm-filter-form">
            <div class="pm-field pm-field-search">
                <label class="pm-label" for="pmSearch">Tìm món ăn</label>
                <div class="pm-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="search" id="pmSearch" class="pm-input" value="{{ request('search') }}" placeholder="Nhập tên món ăn...">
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
                    <i class="fa-solid fa-filter"></i> Lọc
                </button>
                <a href="{{ route('admin.products.index') }}" class="pm-button pm-button-secondary">
                    <i class="fa-solid fa-rotate-left"></i> Xóa lọc
                </a>
            </div>
        </form>

        <!-- BẢNG MÓN ĂN -->
        <div class="pm-table-scroll">
            <table class="pm-table">
                <thead>
                    <tr>
                        <th>Món ăn</th>
                        <th>Danh mục</th>
                        <th>Giá bán</th>
                        <th>Trạng thái</th>
                        <th class="pm-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        @php
                            $productCode = 'MA'.str_pad((string) $product->id_product, 3, '0', STR_PAD_LEFT);
                            $isActive = (bool) $product->is_active;
                            $productPrice = number_format($product->price, 0, ',', '.').'đ';
                            $imagePath = trim((string) $product->image);
                            $productImage = '';

                            if ($imagePath !== '') {
                                $imagePath = str_replace('\\', '/', $imagePath);

                                if (\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://'])) {
                                    $productImage = $imagePath;
                                } else {
                                    $imagePath = ltrim($imagePath, '/');

                                    if (\Illuminate\Support\Str::startsWith($imagePath, 'storage/app/public/')) {
                                        $imagePath = \Illuminate\Support\Str::after($imagePath, 'storage/app/public/');
                                        $productImage = asset('storage/'.$imagePath);
                                    } elseif (\Illuminate\Support\Str::startsWith($imagePath, 'public/storage/')) {
                                        $imagePath = \Illuminate\Support\Str::after($imagePath, 'public/storage/');
                                        $productImage = asset('storage/'.$imagePath);
                                    } elseif (\Illuminate\Support\Str::startsWith($imagePath, 'storage/')) {
                                        $productImage = asset($imagePath);
                                    } elseif (\Illuminate\Support\Str::startsWith($imagePath, 'public/')) {
                                        $productImage = asset(\Illuminate\Support\Str::after($imagePath, 'public/'));
                                    } elseif (is_file(public_path($imagePath))) {
                                        $productImage = asset($imagePath);
                                    } else {
                                        $productImage = asset('storage/'.$imagePath);
                                    }
                                }
                            }
                        @endphp
                        <tr>
                            <td>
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
                            <td>
                                <span class="pm-category">{{ $product->category_name ?? 'Chưa phân loại' }}</span>
                            </td>
                            <td>
                                <strong class="pm-price">{{ $productPrice }}</strong>
                            </td>
                            <td>
                                <span class="pm-status {{ $isActive ? 'pm-status-active' : 'pm-status-inactive' }}">
                                    {{ $isActive ? 'Còn hàng' : 'Hết hàng' }}
                                </span>
                            </td>
                            <td>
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
                        <tr>
                            <td colspan="5" class="pm-empty">
                                <div class="pm-empty-icon">
                                    <i class="fa-solid fa-utensils"></i>
                                </div>
                                <h3>Không tìm thấy món ăn</h3>
                                <p>Chưa có món ăn phù hợp với điều kiện tìm kiếm.</p>
                                <div class="pm-empty-actions">
                                    <a href="{{ route('admin.products.index') }}" class="pm-button pm-button-secondary">
                                        <i class="fa-solid fa-rotate-left"></i> Xóa bộ lọc
                                    </a>
                                    <a href="{{ route('admin.products.create') }}" class="pm-add-button">
                                        <i class="fa-solid fa-plus"></i> Thêm món ăn
                                    </a>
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
        const actionForms = document.querySelectorAll('.pm-confirm-form');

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
        actionForms.forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (submitting) return;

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

            actionForms.forEach(function (form) {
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