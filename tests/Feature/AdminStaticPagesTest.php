<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminStaticPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_uses_the_reference_summary_layout(): void
    {
        $this->withSession(['user_role' => 1])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('TỔNG QUAN QUẢN LÝ')
            ->assertSee('ĐƠN HÀNG TUẦN NÀY')
            ->assertSee('CHỜ XÁC NHẬN');
    }

    public function test_admin_can_open_the_order_list_and_order_detail_mockups(): void
    {
        $customer = User::create([
            'name' => 'Mai Thúy Vy',
            'email' => 'mai@example.com',
            'password' => 'secret123',
            'phone' => '0395943126',
            'role' => 0,
            'status' => 1,
        ]);

        $orderId = DB::table('orders')->insertGetId([
            'id_user' => $customer->id_user,
            'customer_name' => 'Mai Thúy Vy',
            'customer_phone' => '0395943126',
            'customer_address' => '140 Lê Trọng Tấn',
            'id_promotion' => null,
            'discount_amount' => 10000,
            'total_price' => 219000,
            'note' => 'Đặt trước cửa chính',
            'shipping_fee' => 15000,
            'status' => 1,
            'method' => 2,
            'created_at' => '2026-10-28 12:40:00',
            'updated_at' => '2026-10-28 12:42:00',
        ]);

        DB::table('categories')->insert([
            'id_category' => 1,
            'name' => 'Gà rán',
            'status' => 1,
        ]);
        DB::table('products')->insert([
            'id_product' => 1,
            'id_category' => 1,
            'name' => 'Cánh gà BBQ',
            'price' => 69000,
            'description' => null,
            'isFlashSale' => false,
            'flash_sale_end_time' => null,
            'flash_sale_type' => null,
            'flash_sale_value' => null,
            'image' => 'https://example.com/wing.jpg',
            'is_active' => 1,
            'variants' => null,
        ]);
        DB::table('order_details')->insert([
            'id_order_detail' => 1,
            'id_order' => $orderId,
            'id_product' => 1,
            'quantity' => 2,
            'variants_selected' => null,
            'price' => 69000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('DANH SÁCH ĐƠN HÀNG')
            ->assertSee('Mai Thúy Vy')
            ->assertSee('219.000 đ')
            ->assertSee('Đang chuẩn bị');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.orders.show', $orderId))
            ->assertOk()
            ->assertSee('DH001')
            ->assertSee('CHI TIẾT ĐƠN HÀNG:')
            ->assertSee('DANH SÁCH MÓN ĂN CẦN LÀM')
            ->assertSee('Cánh gà BBQ')
            ->assertSee('140 Lê Trọng Tấn');
    }

    public function test_order_list_renders_pagination_links_for_multiple_pages(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);

        for ($orderNumber = 1; $orderNumber <= 11; $orderNumber++) {
            DB::table('orders')->insert([
                'id_user' => $customer->id_user,
                'customer_name' => 'Customer',
                'customer_phone' => '0900000000',
                'customer_address' => 'Địa chỉ test',
                'id_promotion' => null,
                'discount_amount' => 0,
                'total_price' => 100000,
                'note' => 'Đơn test '.$orderNumber,
                'shipping_fee' => 15000,
                'status' => 0,
                'method' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->withSession(['user_role' => 1])
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('aria-label="Phân trang danh sách"', false)
            ->assertSee('aria-current="page">1', false)
            ->assertSee('page=2');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.orders.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('aria-current="page">2', false)
            ->assertSee('rel="prev"', false);
    }

    public function test_order_list_filters_by_status_and_sorts_by_total_price(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);

        foreach ([
            ['name' => 'Pending Low', 'status' => 0, 'total' => 10000, 'created_at' => now()->subDay()],
            ['name' => 'Pending High', 'status' => 0, 'total' => 90000, 'created_at' => now()->subDays(2)],
            ['name' => 'Preparing Order', 'status' => 1, 'total' => 50000, 'created_at' => now()],
        ] as $order) {
            DB::table('orders')->insert([
                'id_user' => $customer->id_user,
                'customer_name' => $order['name'],
                'customer_phone' => '0900000000',
                'customer_address' => 'Địa chỉ test',
                'id_promotion' => null,
                'discount_amount' => 0,
                'total_price' => $order['total'],
                'note' => null,
                'shipping_fee' => 15000,
                'status' => $order['status'],
                'method' => 1,
                'created_at' => $order['created_at'],
                'updated_at' => $order['created_at'],
            ]);
        }

        $response = $this->withSession(['user_role' => 1])
            ->get(route('admin.orders.index', ['status' => 0, 'sort' => 'highest']))
            ->assertOk()
            ->assertSee('Pending High')
            ->assertSee('Pending Low')
            ->assertDontSee('Preparing Order')
            ->assertSee('aria-current="page"', false)
            ->assertSee('value="highest" selected', false);

        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'Pending Low'), strpos($html, 'Pending High'));
    }

    public function test_admin_can_update_order_status(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'id_user' => $customer->id_user,
            'customer_name' => 'Customer',
            'customer_phone' => '0900000000',
            'customer_address' => 'Địa chỉ test',
            'id_promotion' => null,
            'discount_amount' => 0,
            'total_price' => 100000,
            'note' => null,
            'shipping_fee' => 15000,
            'status' => 0,
            'method' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['user_role' => 1])
            ->post(route('admin.orders.update-status', $orderId), ['status' => 2])
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id_order' => $orderId,
            'status' => 2,
        ]);
    }

    public function test_order_status_validation_rejects_invalid_value(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'id_user' => $customer->id_user,
            'customer_name' => 'Customer',
            'customer_phone' => '0900000000',
            'customer_address' => 'Địa chỉ test',
            'id_promotion' => null,
            'discount_amount' => 0,
            'total_price' => 100000,
            'note' => null,
            'shipping_fee' => 15000,
            'status' => 0,
            'method' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['user_role' => 1])
            ->from(route('admin.orders.index'))
            ->post(route('admin.orders.update-status', $orderId), ['status' => 99])
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('orders', [
            'id_order' => $orderId,
            'status' => 0,
        ]);
    }

    public function test_order_status_update_returns_not_found_for_missing_order(): void
    {
        $this->withSession(['user_role' => 1])
            ->post(route('admin.orders.update-status', 999999), ['status' => 2])
            ->assertNotFound();
    }

    public function test_customer_and_employee_pages_render_inside_the_admin_layout(): void
    {
        User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);
        User::create([
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'role' => 1,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('DANH SÁCH KHÁCH HÀNG')
            ->assertSee('customer@example.com')
            ->assertSee('Khóa');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('DANH SÁCH NHÂN VIÊN')
            ->assertSee('staff@example.com')
            ->assertSee('Quản lý đơn hàng');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('THÊM NHÂN VIÊN MỚI');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.edit', 2))
            ->assertOk()
            ->assertSee('CẬP NHẬT THÔNG TIN NHÂN VIÊN');
    }
}
