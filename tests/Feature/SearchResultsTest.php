<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SearchResultsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_account_search_applies_before_pagination_and_combines_with_status(): void
    {
        foreach ([0 => 'customers', 2 => 'users'] as $role => $section) {
            for ($number = 1; $number <= 10; $number++) {
                $this->account("A Tài khoản $number", "$section-$number@example.test", $role);
            }
            $match = $this->account('Đặng Thị Ánh', "$section-anh@example.test", $role);
            $this->account('Đặng Thị Ánh (đã khóa)', "$section-locked@example.test", $role, 0);

            $this->withSession(['user_role' => 1])
                ->get(route("admin.$section.index", ['search' => '  DANG THI A  ', 'status' => 'active']))
                ->assertOk()
                ->assertViewHas($section, fn ($accounts) => $accounts->total() === 1 && $accounts->first()->is($match))
                ->assertSee('value="DANG THI A"', false)
                ->assertSee('search=DANG%20THI%20A', false);

            $this->get(route("admin.$section.index", ['search' => strtoupper($section).'-ANH@']))
                ->assertViewHas($section, fn ($accounts) => $accounts->total() === 1 && $accounts->first()->is($match));

            $this->get(route("admin.$section.index", ['search' => 'Tai khoan', 'status' => 'active']))
                ->assertViewHas($section, fn ($accounts) => $accounts->total() === 10);

            $this->get(route("admin.$section.index", ['search' => '%']))
                ->assertViewHas($section, fn ($accounts) => $accounts->total() === 0);
        }
    }

    public function test_order_search_keeps_customer_scope_and_applies_global_status_and_sort(): void
    {
        $customer = $this->account('Khách hàng', 'owner@example.test');
        $other = $this->account('Khách khác', 'other@example.test');
        $admin = $this->account('Quản trị', 'admin@example.test', 1);
        $older = $this->order($customer, 'Đỗ Ánh', Order::STATUS_DELIVERED, '2026-11-01 10:00:00');
        $hidden = $this->order($other, 'Đỗ Ánh', Order::STATUS_DELIVERED, '2026-11-02 10:00:00');
        for ($number = 0; $number < 11; $number++) {
            $this->order($customer, 'Người nhận mới', Order::STATUS_PENDING, '2026-11-03 10:00:00');
        }

        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->get(route('customer.orders.index', ['search' => '  DO ANH ', 'status' => Order::STATUS_DELIVERED]))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->is($older))
            ->assertDontSee($hidden->orderCode());

        $this->get(route('customer.orders.index', ['search' => 'NGUOI NHAN', 'status' => 0, 'sort' => 'oldest']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 11 && $orders->nextPageUrl() !== null)
            ->assertSee('search=NGUOI%20NHAN&amp;status=0&amp;sort=oldest&amp;page=2', false);

        $this->get(route('customer.orders.index', ['search' => 'NGUOI NHAN', 'status' => 0, 'sort' => 'oldest', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 11 && $orders->count() === 1);

        $this->get(route('customer.orders.index', ['search' => 'DO ANH', 'status' => Order::STATUS_PENDING]))
            ->assertOk()
            ->assertViewHas('statusCounts', fn ($counts) => $counts->get(Order::STATUS_PENDING) === 0)
            ->assertSee('Không tìm thấy đơn hàng')
            ->assertSee('value="DO ANH"', false);

        $this->get(route('customer.orders.index', ['search' => '01/11/2026']))
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->is($older));

        $this->withSession(['user_role' => 1, 'user_id' => $admin->id_user])
            ->get(route('admin.orders.index', ['search' => '#'.strtolower($hidden->orderCode())]))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1)
            ->assertSee($hidden->orderCode());
    }

    public function test_food_and_voucher_search_match_partial_vietnamese_and_keep_filters(): void
    {
        $category = DB::table('categories')->insertGetId(['name' => 'Đồ uống']);
        $otherCategory = DB::table('categories')->insertGetId(['name' => 'Khác']);
        foreach ([$category, $otherCategory] as $categoryId) {
            DB::table('products')->insert([
                'id_category' => $categoryId,
                'name' => 'Trà đào & cam',
                'price' => 30000,
                'image' => '/tra.jpg',
            ]);
        }

        $this->get('/foods?'.http_build_query(['search' => '  TRA DAO &  ', 'category' => $category]))
            ->assertOk()
            ->assertViewHas('foods', fn ($foods) => $foods->count() === 1 && $foods->first()->id_category === $category)
            ->assertSee('search=TRA%20DAO%20%26', false)
            ->assertSee('name="category" value="'.$category.'"', false);

        $admin = $this->account('Quản trị', 'admin@example.test', 1);
        $this->withSession(['user_role' => 1, 'user_id' => $admin->id_user])
            ->get(route('admin.products.index', ['search' => 'DO UONG', 'category' => $category, 'status' => 1]))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 1);

        $voucher = Promotion::query()->create([
            'name' => 'Ưu đãi tháng này',
            'code' => 'GIA_MOI',
            'type' => 1,
            'value' => 10,
            'quantity' => 5,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => 1,
        ]);

        foreach (['uu DAI', 'gia_moi'] as $keyword) {
            $this->get(route('admin.promotions.index', ['search' => $keyword, 'status' => 'active']))
                ->assertOk()
                ->assertViewHas('promotions', fn ($promotions) => $promotions->total() === 1 && $promotions->first()->is($voucher));
        }
        $this->get(route('admin.promotions.index', ['search' => 'gia_moi', 'status' => 'expired']))
            ->assertViewHas('promotions', fn ($promotions) => $promotions->total() === 0);
    }

    private function account(string $name, string $email, int $role = 0, int $status = 1): User
    {
        return User::query()->create(compact('name', 'email', 'role', 'status') + ['password' => 'secret123']);
    }

    private function order(User $user, string $name, int $status, string $createdAt): Order
    {
        $id = DB::table('orders')->insertGetId([
            'id_user' => $user->id_user,
            'customer_name' => $name,
            'customer_phone' => '0901234567',
            'customer_address' => 'Địa chỉ giao hàng',
            'total_price' => 50000,
            'status' => $status,
            'method' => 1,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return Order::query()->findOrFail($id);
    }
}
