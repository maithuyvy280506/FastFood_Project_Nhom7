@extends('layouts.app')

@section('content')
<div class="admin-page">
    @if(session('success'))
        <div class="admin-alert">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="admin-alert admin-alert-error">{{ session('error') }}</div>
    @endif

    <section class="admin-panel table-panel">
        <div class="admin-list-toolbar">
            <h1>DANH SÁCH ĐƠN HÀNG</h1>
            <form class="order-sort-filter" method="GET" action="{{ route('admin.orders.index') }}">
                @if($activeStatus !== null)
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif
                <select class="admin-input filter-select" name="sort" aria-label="Sắp xếp đơn hàng">
                    <option value="newest" @selected($sort === 'newest')>Đơn mới nhất</option>
                    <option value="highest" @selected($sort === 'highest')>Giá trị cao nhất</option>
                </select>
                <button type="submit" class="admin-button order-sort-button">Lọc</button>
            </form>
            <div class="status-tabs" aria-label="Lọc trạng thái">
                @php
                    $statusTabs = [
                        ['value' => null, 'label' => 'Tất cả'],
                        ['value' => 0, 'label' => 'Chờ xác nhận'],
                        ['value' => 4, 'label' => 'Đang chuẩn bị'],
                        ['value' => 5, 'label' => 'Đang giao'],
                        ['value' => 1, 'label' => 'Đã giao'],
                        ['value' => 2, 'label' => 'Đã hủy'],
                    ];
                @endphp
                @foreach($statusTabs as $statusTab)
                    @php
                        $isStatusActive = $statusTab['value'] === null
                            ? $activeStatus === null
                            : (string) $activeStatus === (string) $statusTab['value'];
                        $tabQuery = ['sort' => $sort];
                        if ($statusTab['value'] !== null) {
                            $tabQuery['status'] = $statusTab['value'];
                        }
                    @endphp
                    <a href="{{ route('admin.orders.index', $tabQuery) }}"
                       class="status-tab {{ $isStatusActive ? 'is-active' : '' }}"
                       @if($isStatusActive) aria-current="page" @endif>
                        {{ $statusTab['label'] }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="admin-table-scroll">
            <table class="admin-table order-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Khách hàng</th>
                        <th>Thanh toán</th>
                        <th>Cập nhật</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        @php
                            $statusLabel = $orderStatusLabels[(int) $order->status] ?? 'Không xác định';
                            $statusClass = $orderStatusClasses[(int) $order->status] ?? 'status-unknown';
                            $orderCode = 'DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT);
                            $isFinalStatus = in_array((int) $order->status, $finalOrderStatuses, true);
                        @endphp
                        <tr>
                            <td><strong class="accent-text">{{ $orderCode }}</strong></td>
                            <td>{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') : '—' }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td>{{ $order->method == 2 ? 'Chuyển khoản' : 'Tiền mặt' }}</td>
                            <td>{{ $order->updated_at ? \Carbon\Carbon::parse($order->updated_at)->format('d/m/Y H:i') : '—' }}</td>
                            <td><strong>{{ number_format((int) $order->total_price, 0, ',', '.') }} đ</strong></td>
                            <td><span class="status-pill {{ $statusClass }}">{{ $statusLabel }}</span></td>
                            <td class="order-actions">
                                @if($isFinalStatus)
                                    <span class="order-status-locked">Không thể đổi trạng thái</span>
                                @else
                                    <form action="{{ route('admin.orders.update-status', $order->id_order) }}" method="POST">
                                        @csrf
                                        <select name="status" class="admin-input status-select" aria-label="Trạng thái đơn {{ $orderCode }}">
                                            @foreach($orderStatuses as $statusValue => $statusName)
                                                <option value="{{ $statusValue }}" @selected((int) $order->status === $statusValue)>
                                                    {{ $statusName }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="admin-button">Lưu</button>
                                    </form>
                                @endif
                                <a class="icon-button" href="{{ route('admin.orders.show', $order->id_order) }}" aria-label="Xem chi tiết {{ $orderCode }}">
                                    <i class="fa-regular fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach

                    @if($orders->isEmpty())
                        <tr>
                            <td colspan="8" class="empty-state">Chưa có đơn hàng.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="admin-pagination">
            <span>Tổng {{ $orders->total() }} đơn hàng</span>
            {{ $orders->withQueryString()->links('admin.pagination') }}
        </div>
    </section>
</div>
@endsection
