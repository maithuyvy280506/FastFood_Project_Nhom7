<style>
    .admin-page .product-form-compact {
        font-size: 12px !important;
        line-height: 1.5;
        -webkit-text-size-adjust: 100%;
        text-size-adjust: 100%;
    }
    .admin-page .product-form-compact .admin-form-grid {
        gap: 12px 16px;
    }
    .admin-page .product-form-compact .admin-form-grid > label {
        font-size: var(--ff-font-text);
        line-height: 1.5;
        min-width: 0;
    }
    .admin-page .product-form-compact .admin-input,
    .admin-page .product-form-compact .admin-input option {
        font-family: inherit;
        font-size: var(--ff-font-control);
        line-height: 1.5;
    }
    .admin-page .product-form-compact .admin-input {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        padding: 7px 10px;
        margin-top: 5px;
    }
    .admin-page .product-form-compact input.admin-input:not([type="file"]),
    .admin-page .product-form-compact select.admin-input {
        height: 34px !important;
        min-height: 34px !important;
    }
    .admin-page .product-form-compact textarea.admin-input {
        height: auto;
        min-height: 85px;
        resize: vertical;
    }
    .admin-page .product-form-compact input[type="file"] {
        height: auto;
        min-height: 34px;
    }
    .admin-page .product-form-compact input[type="file"]::file-selector-button {
        font-family: inherit;
        font-size: var(--ff-font-badge);
    }
    .admin-page .product-form-compact small,
    .admin-page .product-form-compact .field-error {
        font-size: var(--ff-font-badge);
    }
    .admin-page .product-form-compact .admin-form-actions {
        gap: 8px;
        margin-top: 14px;
        flex-wrap: wrap;
    }
    .admin-page .product-form-compact .admin-button {
        font-size: var(--ff-font-control);
        min-height: 34px;
        padding: 7px 14px;
        line-height: 1.5;
    }
    .admin-page .product-form-compact-alert {
        font-size: 12px !important;
    }
    .admin-page .admin-form-panel:has(.product-form-compact) h1 {
        font-size: var(--ff-font-title);
        line-height: 1.4;
    }
    @media (max-width: 767px) {
        .admin-page .product-form-compact .admin-form-grid {
            gap: 10px;
        }
        .admin-page .admin-form-panel:has(.product-form-compact) h1 {
            font-size: var(--ff-font-title);
        }
    }
</style>

@if($errors->any())
    <div class="admin-alert admin-alert-error product-form-compact-alert">{{ $errors->first() }}</div>
@endif

<form
    class="product-form-compact"
    action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
    method="POST"
    enctype="multipart/form-data"
>
    @csrf
    @if($product)
        @method('PUT')
    @endif

    <div class="admin-form-grid">
        <label>
            Tên món ăn
            <input class="admin-input" type="text" name="name" value="{{ old('name', $product?->name) }}" maxlength="255" required>
            @error('name')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Giá (đồng)
            <input class="admin-input" type="number" name="price" value="{{ old('price', $product?->price) }}" min="1" step="1" required>
            @error('price')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Danh mục
            <select class="admin-input" name="id_category" required>
                <option value="">Chọn danh mục</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id_category }}" @selected((string) old('id_category', $product?->id_category) === (string) $category->id_category)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('id_category')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label>
            Trạng thái
            <select class="admin-input" name="is_active" required>
                <option value="1" @selected((string) old('is_active', $product === null ? '1' : (string) (int) $product->is_active) === '1')>Còn hàng</option>
                <option value="0" @selected((string) old('is_active', $product === null ? '1' : (string) (int) $product->is_active) === '0')>Hết hàng</option>
            </select>
            @error('is_active')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label class="product-description-field">
            Mô tả
            <textarea class="admin-input" name="description" rows="4" maxlength="5000">{{ old('description', $product?->description) }}</textarea>
            @error('description')<small class="field-error">{{ $message }}</small>@enderror
        </label>
        <label class="product-image-field">
            Ảnh món ăn {{ $product ? '(chọn ảnh mới nếu muốn thay đổi)' : '' }}
            <input class="admin-input" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" {{ $product ? '' : 'required' }}>
            <small>JPG, PNG hoặc WebP; tối đa 5 MB.</small>
            @error('image')<small class="field-error">{{ $message }}</small>@enderror
            @if($product)
                <img
                    class="product-image-preview"
                    src="{{ \Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                    alt="{{ $product->name }}"
                >
            @endif
        </label>
    </div>

    <div class="admin-form-actions">
        <button type="submit" class="admin-button">{{ $product ? 'LƯU THAY ĐỔI' : 'THÊM MÓN ĂN' }}</button>
        <a href="{{ route('admin.products.index') }}" class="admin-button admin-button-muted">HỦY BỎ</a>
    </div>
</form>
