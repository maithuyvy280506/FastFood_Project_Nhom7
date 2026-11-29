@extends('layouts.app')

@section('content')
<div class="admin-page">
    @include('admin.partials.food-management-tabs', ['activeTab' => 'products'])

    @if(session('success'))
        <div class="admin-alert">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="admin-alert admin-alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="admin-alert admin-alert-error">{{ $errors->first() }}</div>
    @endif

    <section class="admin-panel table-panel">
        <div class="admin-list-toolbar product-list-toolbar">
            <h1>QUẢN LÝ MÓN ĂN</h1>
            <a href="{{ route('admin.products.create') }}" class="admin-button">
                <i class="fa-solid fa-plus"></i> Thêm món ăn
            </a>
        </div>

        <form action="{{ route('admin.products.index') }}" method="GET" class="product-filter-form">
            <label>
                <span>Tìm món</span>
                <input class="admin-input" type="search" name="search" value="{{ request('search') }}" placeholder="Nhập tên món ăn">
            </label>
            <label>
                <span>Danh mục</span>
                <select class="admin-input" name="category">
                    <option value="">Tất cả danh mục</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id_category }}" @selected((string) request('category') === (string) $category->id_category)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Trạng thái</span>
                <select class="admin-input" name="status">
                    <option value="">Tất cả trạng thái</option>
                    <option value="1" @selected(request('status') === '1')>Còn hàng</option>
                    <option value="0" @selected(request('status') === '0')>Hết hàng</option>
                </select>
            </label>
            <button type="submit" class="admin-button">Lọc</button>
            <a href="{{ route('admin.products.index') }}" class="admin-button admin-button-muted">Xóa lọc</a>
        </form>

        <div class="admin-table-scroll">
            <table class="admin-table product-table">
                <thead>
                    <tr>
                        <th>Món ăn</th>
                        <th>Danh mục</th>
                        <th>Giá</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td>
                                <div class="product-name-cell">
                                    <img
                                        src="{{ \Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                                        alt="{{ $product->name }}"
                                    >
                                    <div>
                                        <strong>{{ $product->name }}</strong>
                                        <small>Mã món: {{ $product->id_product }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $product->category_name }}</td>
                            <td>{{ number_format($product->price, 0, ',', '.') }} đ</td>
                            <td>
                                <span class="status-pill {{ $product->is_active ? 'status-active' : 'status-inactive' }}">
                                    {{ $product->is_active ? 'Còn hàng' : 'Hết hàng' }}
                                </span>
                            </td>
                            <td>
                                <div class="product-actions">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="action-button action-edit">Sửa</a>
                                    <form action="{{ route('admin.products.update-status', $product) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $product->is_active ? 0 : 1 }}">
                                        <button type="submit" class="action-button {{ $product->is_active ? 'action-lock' : 'action-unlock' }}">
                                            {{ $product->is_active ? 'Hết hàng' : 'Còn hàng' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa món ăn này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-button action-lock">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">Chưa có món ăn phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="admin-pagination product-pagination">
            <span>
                Hiển thị {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}
                trên {{ $products->total() }} món
            </span>
            {{ $products->links() }}
        </div>
    </section>
</div>
@endsection
