@extends('layouts.app')

@section('content')
<div class="admin-page">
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
            <h1>QUẢN LÝ KHUYẾN MÃI</h1>
            <a href="{{ route('admin.promotions.create') }}" class="admin-button">
                <i class="fa-solid fa-plus"></i> Thêm mã khuyến mãi
            </a>
        </div>

        <form action="{{ route('admin.promotions.index') }}" method="GET" class="product-filter-form">
            <label>
                <span>Tìm mã / tên</span>
                <input class="admin-input" type="search" name="search" value="{{ request('search') }}" placeholder="Nhập mã hoặc tên">
            </label>
            <label>
                <span>Trạng thái</span>
                <select class="admin-input" name="status">
                    <option value="">Tất cả trạng thái</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="upcoming" @selected(request('status') === 'upcoming')>Upcoming</option>
                    <option value="expired" @selected(request('status') === 'expired')>Expired</option>
                </select>
            </label>
            <button type="submit" class="admin-button">Lọc</button>
            <a href="{{ route('admin.promotions.index') }}" class="admin-button admin-button-muted">Xóa lọc</a>
        </form>

        <div class="admin-table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Tên khuyến mãi</th>
                        <th>Loại / Giá trị</th>
                        <th>Đơn tối thiểu</th>
                        <th>Đã dùng / Số lượng</th>
                        <th>Thời hạn</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($promotions as $promotion)
                        @php($statusLabel = $promotion->statusLabel())
                        <tr>
                            <td><strong class="accent-text">{{ $promotion->code }}</strong></td>
                            <td>{{ $promotion->name }}</td>
                            <td>
                                @if($promotion->type === 1)
                                    Percent · {{ $promotion->value }}%
                                @elseif($promotion->type === 2)
                                    Fixed · {{ number_format($promotion->value, 0, ',', '.') }} đ
                                @else
                                    Shipping · {{ number_format($promotion->value, 0, ',', '.') }} đ
                                @endif
                            </td>
                            <td>{{ number_format($promotion->min_order_value, 0, ',', '.') }} đ</td>
                            <td>{{ $promotion->used }} / {{ $promotion->quantity }}</td>
                            <td>{{ $promotion->start_date->format('d/m/Y') }} – {{ $promotion->end_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="status-pill {{ $statusLabel === 'Active' ? 'status-active' : ($statusLabel === 'Upcoming' ? 'status-pending' : 'status-inactive') }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td>
                                <div class="product-actions">
                                    <a href="{{ route('admin.promotions.edit', $promotion) }}" class="action-button action-edit">Sửa</a>
                                    <form action="{{ route('admin.promotions.destroy', $promotion) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa mã khuyến mãi này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-button action-lock">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state">Chưa có mã khuyến mãi phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="admin-pagination product-pagination">
            <span>
                Hiển thị {{ $promotions->firstItem() ?? 0 }}–{{ $promotions->lastItem() ?? 0 }}
                trên {{ $promotions->total() }} mã
            </span>
            {{ $promotions->links() }}
        </div>
    </section>
</div>
@endsection
