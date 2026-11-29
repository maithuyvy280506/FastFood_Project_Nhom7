@if($errors->any())
    <div class="admin-alert admin-alert-error">{{ $errors->first() }}</div>
@endif

<form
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
