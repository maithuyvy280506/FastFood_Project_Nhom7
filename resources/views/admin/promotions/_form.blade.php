@if($errors->any())
    <div class="admin-alert admin-alert-error">{{ $errors->first() }}</div>
@endif

<form
    action="{{ $promotion ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}"
    method="POST"
>
    @csrf
    @if($promotion)
        @method('PUT')
    @endif

    <div class="admin-form-grid">
        <label>
            Mã khuyến mãi
            <input class="admin-input is-readonly" value="{{ $nextCode }}" readonly>
            <small>Mã được tạo tự động theo mã số lớn nhất hiện có.</small>
        </label>
        <label>
            Tên khuyến mãi
            <input class="admin-input" type="text" name="name" value="{{ old('name', $promotion?->name) }}" maxlength="255" required>
            @error('name')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Loại giảm giá
            <select class="admin-input" name="type" required>
                <option value="1" @selected((string) old('type', $promotion?->type ?? 1) === '1')>Percent (%)</option>
                <option value="2" @selected((string) old('type', $promotion?->type ?? 1) === '2')>Fixed (VNĐ)</option>
                <option value="3" @selected((string) old('type', $promotion?->type ?? 1) === '3')>Shipping (VNĐ)</option>
            </select>
            @error('type')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Giá trị giảm
            <input class="admin-input" type="number" name="value" value="{{ old('value', $promotion?->value ?? 0) }}" min="0" step="1" required>
            <small>Percent tối đa 100%; Fixed và Shipping nhập số tiền VNĐ.</small>
            @error('value')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Giá trị đơn hàng tối thiểu (VNĐ)
            <input class="admin-input" type="number" name="min_order_value" value="{{ old('min_order_value', $promotion?->min_order_value ?? 0) }}" min="0" step="1" required>
            @error('min_order_value')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Số lượng mã
            <input class="admin-input" type="number" name="quantity" value="{{ old('quantity', $promotion?->quantity ?? 100) }}" min="{{ $promotion?->used ?? 0 }}" step="1" required>
            @if($promotion)
                <small>Đã sử dụng: {{ $promotion->used }} mã.</small>
            @endif
            @error('quantity')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Ngày bắt đầu
            <input class="admin-input" type="date" name="start_date" value="{{ old('start_date', $promotion?->start_date?->format('Y-m-d')) }}" required>
            @error('start_date')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Ngày kết thúc
            <input class="admin-input" type="date" name="end_date" value="{{ old('end_date', $promotion?->end_date?->format('Y-m-d')) }}" required>
            @error('end_date')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Trạng thái
            <select class="admin-input" name="status" required>
                <option value="1" @selected((string) old('status', $promotion?->status ?? 1) === '1')>Active</option>
                <option value="0" @selected((string) old('status', $promotion?->status ?? 1) === '0')>Expired</option>
            </select>
            @error('status')<small class="field-error">{{ $message }}</small>@enderror
        </label>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-button">{{ $promotion ? 'LƯU THAY ĐỔI' : 'THÊM KHUYẾN MÃI' }}</button>
        <a href="{{ route('admin.promotions.index') }}" class="admin-button admin-button-muted">HỦY BỎ</a>
    </div>
</form>
