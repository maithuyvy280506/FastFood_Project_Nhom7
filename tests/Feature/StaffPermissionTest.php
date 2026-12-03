<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffPermissionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_staff_login_redirects_to_order_list(): void
    {
        $staff = $this->createUser(2);

        $response = $this->post('/login', [
            'Username' => $staff->email,
            'Password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.orders.index'));
        $this->assertSame(2, session('user_role'));
    }

    public function test_staff_can_view_allowed_admin_pages_and_update_status(): void
    {
        $staff = $this->createUser(2);
        $categoryId = $this->createCategory();
        $product = $this->createProduct($categoryId);
        $customer = $this->createUser(0);
        $order = Order::query()->create([
            'id_user' => $customer->id_user,
            'customer_name' => 'Khách hàng',
            'customer_phone' => '0900000000',
            'customer_address' => 'TP. Hồ Chí Minh',
            'total_price' => 49000,
            'status' => Order::STATUS_PENDING,
            'method' => 1,
        ]);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.customers.index'))
            ->assertOk();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.products.index'))
            ->assertOk();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.orders.index'))
            ->assertOk();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.orders.show', $order->id_order))
            ->assertOk();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->patch(route('admin.orders.update-status', $order), ['status' => Order::STATUS_PREPARING])
            ->assertRedirect(route('admin.orders.index'));

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.update-status', $product), ['is_active' => 0])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'is_active' => 0,
        ]);

        $this->assertNotSame(null, $customer->id_user);
    }

    public function test_staff_cannot_access_admin_only_admin_pages(): void
    {
        $staff = $this->createUser(2);
        $categoryId = $this->createCategory();
        $product = $this->createProduct($categoryId);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.flash-sales.index'))
            ->assertOk();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.banners.index'))
            ->assertOk();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.promotions.index'))
            ->assertOk();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.products.create'))
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->put(route('admin.products.update', $product), [])
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();
    }

    public function test_staff_cannot_lock_customers_or_add_items_to_cart(): void
    {
        $staff = $this->createUser(2);
        $customer = $this->createUser(0);
        $categoryId = $this->createCategory();
        $product = $this->createProduct($categoryId);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->post(route('admin.customers.toggle-status', $customer->id_user))
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->post(route('cart.add'), ['id_product' => $product->id_product, 'quantity' => 1])
            ->assertForbidden();
    }

    public function test_staff_can_update_but_cannot_add_or_delete_banners(): void
    {
        $staff = $this->createUser(2);
        $banner = Banner::query()->create([
            'image' => 'https://example.test/banner.jpg',
            'status' => 1,
        ]);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->patch(route('admin.banners.update', $banner), [
                'image_url' => 'https://example.test/updated-banner.jpg',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseHas('banners', [
            'id_banner' => $banner->id_banner,
            'image' => 'https://example.test/updated-banner.jpg',
        ]);
    }

    public function test_staff_cannot_create_or_delete_banner_flash_sale_or_voucher(): void
    {
        $staff = $this->createUser(2);
        $banner = Banner::query()->create([
            'image' => 'https://example.test/banner.jpg',
            'status' => 1,
        ]);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->post(route('admin.banners.store'), ['image_url' => 'https://example.test/new.jpg'])
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->delete(route('admin.banners.destroy', $banner))
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->post(route('admin.flash-sales.store'), [])
            ->assertForbidden();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->post(route('admin.promotions.store'), [])
            ->assertForbidden();
    }

    public function test_locked_or_role_changed_staff_is_forbidden_on_next_request(): void
    {
        $staff = $this->createUser(2);

        $staff->update(['status' => 0]);
        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.orders.index'))
            ->assertForbidden();

        $staff->update(['status' => 1, 'role' => 0]);
        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get(route('admin.orders.index'))
            ->assertForbidden();
    }

    private function createUser(int $role): User
    {
        return User::query()->create([
            'name' => $role === 2 ? 'Nhân viên' : 'Khách hàng',
            'email' => $role === 2 ? 'staff@example.test' : 'customer@example.test',
            'phone' => '0900000000',
            'password' => Hash::make('secret123'),
            'role' => $role,
            'status' => 1,
        ]);
    }

    private function createCategory(): int
    {
        return (int) DB::table('categories')->insertGetId([
            'name' => 'Món chính',
        ]);
    }

    private function createProduct(int $categoryId): Product
    {
        return Product::query()->create([
            'name' => 'Burger Staff',
            'price' => 49000,
            'description' => 'Món kiểm thử',
            'id_category' => $categoryId,
            'is_active' => 1,
            'image' => 'https://example.test/burger.jpg',
        ]);
    }
}
