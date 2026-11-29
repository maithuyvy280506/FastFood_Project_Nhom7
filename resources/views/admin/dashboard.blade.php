@extends('layouts.app')

@section('content')
<div class="admin-page admin-dashboard">
    <section class="admin-panel dashboard-toolbar">
        <h1>TỔNG QUAN QUẢN LÝ (Trang Mẫu)</h1>
        <form class="dashboard-date-filter">
            <label for="date-from">Từ</label>
            <input id="date-from" type="date" value="2026-10-10">
            <label for="date-to">đến</label>
            <input id="date-to" type="date" value="2026-11-08">
            <button type="button" class="admin-button">Lọc</button>
        </form>
    </section>

    <section class="dashboard-stats" aria-label="Thống kê tổng quan">
        <article class="admin-panel stat-card">
            <span class="stat-icon stat-icon-orange"><i class="fa-solid fa-sack-dollar"></i></span>
            <div><p>Doanh thu</p><strong>1,621,300 đ</strong><small class="stat-growth">↑ 83.2%</small></div>
        </article>
        <article class="admin-panel stat-card">
            <span class="stat-icon stat-icon-green"><i class="fa-solid fa-check"></i></span>
            <div><p>Đơn thành công</p><strong>8</strong></div>
        </article>
        <article class="admin-panel stat-card">
            <span class="stat-icon stat-icon-blue"><i class="fa-solid fa-clipboard-list"></i></span>
            <div><p>Tổng đơn</p><strong>55</strong></div>
        </article>
        <article class="admin-panel stat-card">
            <span class="stat-icon stat-icon-red"><i class="fa-solid fa-ban"></i></span>
            <div><p>Tỉ lệ hủy đơn</p><strong>20 %</strong></div>
        </article>
    </section>

    <section class="dashboard-main-grid">
        <article class="admin-panel chart-panel">
            <div class="admin-panel-heading">
                <h2>ĐƠN HÀNG TUẦN NÀY</h2>
                <span>02/11 - 08/11</span>
            </div>
            <div class="chart-wrap">
                <svg class="orders-chart" viewBox="0 0 760 250" role="img" aria-label="Biểu đồ số lượng đơn hàng trong tuần">
                    <line x1="46" y1="20" x2="46" y2="210" class="chart-axis"/>
                    <line x1="46" y1="210" x2="744" y2="210" class="chart-axis"/>
                    <line x1="46" y1="20" x2="744" y2="20" class="chart-gridline"/>
                    <text x="20" y="25" class="chart-label">1</text>
                    <text x="20" y="215" class="chart-label">0</text>
                    <polyline points="46,210 162,210 278,210 394,210 510,210 626,210 744,20" class="chart-line"/>
                    <g class="chart-points">
                        <circle cx="46" cy="210" r="4"/><circle cx="162" cy="210" r="4"/>
                        <circle cx="278" cy="210" r="4"/><circle cx="394" cy="210" r="4"/>
                        <circle cx="510" cy="210" r="4"/><circle cx="626" cy="210" r="4"/>
                        <circle cx="744" cy="20" r="4"/>
                    </g>
                    <text x="42" y="235" class="chart-label">T2</text>
                    <text x="158" y="235" class="chart-label">T3</text>
                    <text x="274" y="235" class="chart-label">T4</text>
                    <text x="390" y="235" class="chart-label">T5</text>
                    <text x="506" y="235" class="chart-label">T6</text>
                    <text x="622" y="235" class="chart-label">T7</text>
                    <text x="732" y="235" class="chart-label">CN</text>
                </svg>
            </div>
        </article>

        <article class="admin-panel pending-panel">
            <div class="admin-panel-heading"><h2>CHỜ XÁC NHẬN</h2></div>
            <div class="pending-table-heading"><span>Mã đơn</span><span>Trạng thái</span></div>
            @foreach($pendingOrders as $order)
                <a class="pending-order-row" href="{{ route('admin.orders.show', substr($order['code'], 2)) }}">
                    <span><strong>{{ $order['code'] }}</strong><small>{{ $order['createdAt'] }}</small></span>
                    <span class="status-pill status-pending">Chờ xác nhận</span>
                </a>
            @endforeach
        </article>
    </section>

    <section class="dashboard-tops">
        <article class="admin-panel top-panel">
            <div class="admin-panel-heading"><h2>TOP TÀI XẾ</h2></div>
            @foreach($topDrivers as $index => $driver)
                <div class="top-row"><span class="top-rank">{{ $index + 1 }}</span><strong>{{ $driver['name'] }}</strong><span>{{ $driver['orders'] }} đơn</span></div>
            @endforeach
        </article>
        <article class="admin-panel top-panel">
            <div class="admin-panel-heading"><h2>TOP KHÁCH HÀNG</h2></div>
            @foreach($topCustomers as $index => $customer)
                <div class="top-row"><span class="top-rank">{{ $index + 1 }}</span><strong>{{ $customer['name'] }}</strong><span>{{ $customer['spent'] }}</span></div>
            @endforeach
        </article>
        <article class="admin-panel top-panel">
            <div class="admin-panel-heading"><h2>TOP MÓN ĂN</h2></div>
            @foreach($topFoods as $index => $food)
                <div class="top-row"><span class="top-rank">{{ $index + 1 }}</span><strong>{{ $food['name'] }}</strong><span>{{ $food['quantity'] }} phần</span></div>
            @endforeach
        </article>
    </section>
</div>
@endsection
