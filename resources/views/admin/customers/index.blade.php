@extends('layouts.app')

@section('content')
<div class="admin-page">
    @if(session('success'))
        <div class="admin-alert">{{ session('success') }}</div>
    @endif

    <section class="admin-panel table-panel">
        <div class="admin-list-toolbar">
            <h1>DANH SÁCH KHÁCH HÀNG</h1>
            <div class="status-tabs">
                <a href="{{ route('admin.customers.index') }}" class="status-tab {{ $activeStatus === null ? 'is-active' : '' }}" @if($activeStatus === null) aria-current="page" @endif>Tất cả</a>
                <a href="{{ route('admin.customers.index', ['status' => 'active']) }}" class="status-tab {{ $activeStatus === 'active' ? 'is-active' : '' }}" @if($activeStatus === 'active') aria-current="page" @endif>Active</a>
                <a href="{{ route('admin.customers.index', ['status' => 'inactive']) }}" class="status-tab {{ $activeStatus === 'inactive' ? 'is-active' : '' }}" @if($activeStatus === 'inactive') aria-current="page" @endif>Inactive</a>
            </div>
        </div>
        <div class="admin-table-scroll">
            <table class="admin-table customer-table">
                <thead><tr><th>STT</th><th>Mã khách hàng</th><th>Họ và tên</th><th>Số điện thoại</th><th>Email</th><th>Địa chỉ</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            @php
                                $rowNumber = $customers->firstItem() + $loop->index;
                            @endphp
                            <td>{{ $rowNumber }}</td>
                            <td><strong class="accent-text">KH{{ str_pad((string) $customer->id_user, 3, '0', STR_PAD_LEFT) }}</strong></td>
                            <td><strong>{{ $customer->name }}</strong></td>
                            <td>{{ $customer->phone ?: '—' }}</td>
                            <td>{{ $customer->email }}</td>
                            <td>{{ $customer->address ?: '—' }}</td>
                            <td><span class="status-pill {{ $customer->status ? 'status-active' : 'status-inactive' }}">{{ $customer->status ? 'Active' : 'Inactive' }}</span></td>
                            <td>{{ $customer->created_at?->format('Y-m-d') ?? '—' }}</td>
                            <td>
                                <form action="{{ route('admin.customers.toggle-status', $customer->id_user) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="action-button {{ $customer->status ? 'action-lock' : 'action-unlock' }}">
                                        {{ $customer->status ? 'Khóa' : 'Mở khóa' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-state">Chưa có dữ liệu khách hàng.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="admin-pagination">
            <span>Tổng {{ $customers->total() }} khách hàng</span>
            {{ $customers->withQueryString()->links('admin.pagination') }}
        </div>
    </section>
</div>
@endsection
