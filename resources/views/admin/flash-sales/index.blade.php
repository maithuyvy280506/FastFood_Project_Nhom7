@extends('layouts.app')

@section('content')
<div class="admin-page">
    @include('admin.partials.food-management-tabs', ['activeTab' => 'flash-sales'])

    @if(session('success'))
        <div class="admin-alert">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="admin-alert admin-alert-error">{{ $errors->first() }}</div>
    @endif

    @if($activeFlashSale)
        <div class="flash-sale-notice">
            Đang diễn ra Flash Sale cho <strong>{{ $activeFlashSale->name }}</strong>.
            Bạn có thể tạo chương trình mới sau khi khung giờ này kết thúc.
        </div>
    @endif

    <section class="admin-panel flash-sale-form-panel">
        <div class="admin-panel-heading">
            <h1>CẤU HÌNH FLASH SALE</h1>
            <span>Mỗi lần chỉ áp dụng cho một món; không có chương trình trùng khung giờ.</span>
        </div>

        <form action="{{ route('admin.flash-sales.store') }}" method="POST">
            @csrf
            <div class="flash-sale-form-grid">
                <label>
                    Món ăn còn hàng
                    <select class="admin-input" name="product_id" required>
                        <option value="">Chọn món ăn</option>
                        @foreach($availableProducts as $product)
                            <option value="{{ $product->id_product }}" @selected((string) old('product_id') === (string) $product->id_product)>
                                {{ $product->name }} — {{ number_format($product->price, 0, ',', '.') }}đ
                            </option>
                        @endforeach
                    </select>
                    @if($availableProducts->isEmpty())
                        <small class="field-error">Hiện không có món nào còn hàng để chọn.</small>
                    @endif
                    @error('product_id')<small class="field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    Kiểu giảm giá
                    <select class="admin-input" name="flash_sale_type" id="flashSaleType" required>
                        <option value="1" @selected(old('flash_sale_type', '1') === '1')>Giảm theo phần trăm (%)</option>
                        <option value="2" @selected(old('flash_sale_type') === '2')>Giảm số tiền (đồng)</option>
                    </select>
                    @error('flash_sale_type')<small class="field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    Mức giảm <span id="flashSaleValueUnit">(%)</span>
                    <input
                        class="admin-input"
                        type="number"
                        name="flash_sale_value"
                        id="flashSaleValue"
                        value="{{ old('flash_sale_value') }}"
                        min="1"
                        step="1"
                        required
                    >
                    <small id="flashSaleValueHelp">Nhập từ 1 đến 100 phần trăm.</small>
                    @error('flash_sale_value')<small class="field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    Bắt đầu lúc
                    <input
                        class="admin-input"
                        type="datetime-local"
                        name="flash_sale_start_time"
                        value="{{ old('flash_sale_start_time', $defaultStartTime) }}"
                        required
                    >
                    @error('flash_sale_start_time')<small class="field-error">{{ $message }}</small>@enderror
                </label>

                <label>
                    Kết thúc lúc
                    <input
                        class="admin-input"
                        type="datetime-local"
                        name="flash_sale_end_time"
                        value="{{ old('flash_sale_end_time', $defaultEndTime) }}"
                        required
                    >
                    @error('flash_sale_end_time')<small class="field-error">{{ $message }}</small>@enderror
                </label>
            </div>

            @error('flash_sale')<div class="admin-alert admin-alert-error flash-sale-form-error">{{ $message }}</div>@enderror
            <div class="admin-form-actions">
                <button type="submit" class="admin-button" @disabled($availableProducts->isEmpty())>
                    <i class="fa-solid fa-bolt"></i> TẠO FLASH SALE
                </button>
            </div>
        </form>
    </section>

    <section class="admin-panel table-panel">
        <div class="admin-list-toolbar">
            <h1>DANH SÁCH FLASH SALE</h1>
            <span class="flash-sale-count">{{ $flashSales->count() }} chương trình</span>
        </div>
        <div class="admin-table-scroll">
            <table class="admin-table flash-sale-table">
                <thead>
                    <tr>
                        <th>Món ăn</th>
                        <th>Mức giảm</th>
                        <th>Thời gian</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($flashSales as $flashSale)
                        <tr>
                            <td>
                                <strong>{{ $flashSale->name }}</strong>
                                <small class="flash-sale-category">{{ $flashSale->category_name }}</small>
                            </td>
                            <td>
                                @if($flashSale->flash_sale_type === 1)
                                    {{ $flashSale->flash_sale_value }}%
                                @elseif($flashSale->flash_sale_type === 2)
                                    {{ number_format($flashSale->flash_sale_value ?? 0, 0, ',', '.') }}đ
                                @else
                                    Chưa cấu hình
                                @endif
                                <small class="flash-sale-price">
                                    Giá hiện tại: {{ number_format($flashSale->currentPrice(), 0, ',', '.') }}đ
                                </small>
                            </td>
                            <td>
                                <div>{{ $flashSale->flash_sale_start_time?->format('d/m/Y H:i') ?? 'Chưa thiết lập' }}</div>
                                <small class="flash-sale-category">
                                    đến {{ $flashSale->flash_sale_end_time?->format('d/m/Y H:i') ?? 'chưa thiết lập' }}
                                </small>
                            </td>
                            <td>
                                @if($flashSale->isFlashSaleActive())
                                    <span class="status-pill status-active">Đang diễn ra</span>
                                @elseif($flashSale->flash_sale_start_time?->isFuture())
                                    <span class="status-pill status-pending">Sắp diễn ra</span>
                                @else
                                    <span class="status-pill status-inactive">Đã kết thúc</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">Chưa có chương trình Flash Sale nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const type = document.getElementById('flashSaleType');
        const value = document.getElementById('flashSaleValue');
        const unit = document.getElementById('flashSaleValueUnit');
        const help = document.getElementById('flashSaleValueHelp');

        function updateDiscountHelp() {
            const isPercentage = type.value === '1';
            unit.textContent = isPercentage ? '(%)' : '(đồng)';
            help.textContent = isPercentage
                ? 'Nhập từ 1 đến 100 phần trăm.'
                : 'Số tiền giảm không được lớn hơn giá món ăn.';
            value.max = isPercentage ? '100' : '';
        }

        type.addEventListener('change', updateDiscountHelp);
        updateDiscountHelp();
    });
</script>
@endsection
