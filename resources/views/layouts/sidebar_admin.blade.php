@php
    $currentRole = (int) session('user_role', 0);
    $isAdmin = $currentRole === 1;
    $isStaff = $currentRole === 2;
@endphp

<aside class="sidebar admin-sidebar" id="appSidebar">
    <!-- TỔNG QUAN -->
    @if ($isAdmin)
        <div class="sidebar-section-title">TỔNG QUAN</div>
        <ul class="sidebar-menu">
            <li>
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->is('admin/dashboard*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i>
                    <span>Quản lý cửa hàng</span>
                </a>
            </li>
        </ul>
    @endif

    <!-- QUẢN LÝ HỆ THỐNG -->
    <div class="sidebar-section-title">QUẢN LÝ HỆ THỐNG</div>
    <ul class="sidebar-menu">
        <li>
            <a href="{{ route('admin.customers.index') }}" class="{{ request()->is('admin/customers*') ? 'active' : '' }}">
                <i class="fa-solid fa-users"></i>
                <span>Quản lý khách hàng</span>
            </a>
        </li>

        @if ($isAdmin)
            <li>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->is('admin/users*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>Quản lý nhân viên</span>
                </a>
            </li>
        @endif

        <li>
            <a href="{{ route('admin.products.index') }}" class="{{ request()->is('admin/products*') ? 'active' : '' }}">
                <i class="fa-solid fa-utensils"></i>
                <span>Quản lý món ăn</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.flash-sales.index') }}" class="{{ request()->is('admin/flash-sales*') ? 'active' : '' }}">
                <i class="fa-solid fa-bolt"></i>
                <span>Quản lý flash sale</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.banners.index') }}" class="{{ request()->is('admin/banners*') ? 'active' : '' }}">
                <i class="fa-regular fa-images"></i>
                <span>Quản lý banner</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.orders.index') }}" class="{{ request()->is('admin/orders*') ? 'active' : '' }}">
                <i class="fa-solid fa-receipt"></i>
                <span>Quản lý đơn hàng</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.promotions.index') }}" class="{{ request()->is('admin/promotions*') ? 'active' : '' }}">
                <i class="fa-solid fa-tags"></i>
                <span>Quản lý voucher</span>
            </a>
        </li>
    </ul>

    <!-- ĐIỀU HƯỚNG -->
    <div class="sidebar-section-title">ĐIỀU HƯỚNG</div>
    <ul class="sidebar-menu">
        <li>
            <a href="{{ url('/foods') }}">
                <i class="fa-solid fa-store"></i>
                <span>Xem cửa hàng</span>
            </a>
        </li>
    </ul>
</aside>