<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminPromotionManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_view_promotions_and_their_effective_status(): void
    {
        $this->travelTo('2026-01-15 12:00:00');

        $activePromotion = $this->createPromotion([
            'code' => 'PROMO101',
            'name' => 'Mã đang hoạt động',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => 1,
        ]);
        $expiredPromotion = $this->createPromotion([
            'code' => 'PROMO102',
            'name' => 'Mã đã hết hạn',
            'start_date' => now()->subDays(3),
            'end_date' => now()->subDay(),
            'status' => 1,
        ]);
        $upcomingPromotion = $this->createPromotion([
            'code' => 'PROMO103',
            'name' => 'Mã sắp diễn ra',
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(3),
            'status' => 1,
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->get(route('admin.promotions.index'));

        $response->assertOk()
            ->assertSee($activePromotion->code)
            ->assertSee('Active')
            ->assertSee($expiredPromotion->code)
            ->assertSee('Expired');
        $response->assertSee($upcomingPromotion->code)
            ->assertSee('Upcoming');
    }

    public function test_new_promotion_code_uses_the_largest_numeric_suffix_plus_one(): void
    {
        $this->travelTo('2026-01-15 12:00:00');
        $this->createPromotion(['code' => 'PROMO009']);
        $this->createPromotion(['code' => 'PROMO013']);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.promotions.create'))
            ->assertOk()
            ->assertSee('value="PROMO014"', false);

        $response = $this->withSession(['user_role' => 1])
            ->post(route('admin.promotions.store'), $this->validPromotionData([
                'name' => 'Ưu đãi mới',
                'type' => 1,
                'value' => 15,
            ]));

        $response->assertRedirect(route('admin.promotions.index'))
            ->assertSessionHas('success', 'Đã thêm mã khuyến mãi PROMO014.');

        $this->assertDatabaseHas('promotions', [
            'code' => 'PROMO014',
            'name' => 'Ưu đãi mới',
            'type' => 1,
            'value' => 15,
            'start_date' => '2026-01-16 00:00:00',
            'end_date' => '2026-01-18 23:59:59',
        ]);
    }

    public function test_admin_can_update_promotion_without_changing_its_generated_code(): void
    {
        $promotion = $this->createPromotion(['code' => 'PROMO020']);

        $response = $this->withSession(['user_role' => 1])
            ->put(route('admin.promotions.update', $promotion), $this->validPromotionData([
                'code' => 'PROMO999',
                'name' => 'Tên đã cập nhật',
                'type' => 3,
                'value' => 12000,
                'status' => 0,
            ]));

        $response->assertRedirect(route('admin.promotions.index'))
            ->assertSessionHas('success', 'Đã cập nhật mã khuyến mãi PROMO020.');

        $this->assertDatabaseHas('promotions', [
            'id_promotion' => $promotion->id_promotion,
            'code' => 'PROMO020',
            'name' => 'Tên đã cập nhật',
            'type' => 3,
            'value' => 12000,
            'status' => 0,
        ]);
    }

    public function test_promotion_creation_rejects_an_end_date_before_its_start_date(): void
    {
        $invalidDates = $this->validPromotionData([
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-09',
        ]);
        $dateResponse = $this->withSession(['user_role' => 1])
            ->from(route('admin.promotions.create'))
            ->post(route('admin.promotions.store'), $invalidDates);

        $dateResponse->assertRedirect()
            ->assertSessionHasErrors('end_date');
        $this->assertDatabaseMissing('promotions', ['code' => 'PROMO001']);
    }

    public function test_promotion_creation_rejects_a_percentage_greater_than_one_hundred(): void
    {
        $percentResponse = $this->withSession(['user_role' => 1])
            ->from(route('admin.promotions.create'))
            ->post(route('admin.promotions.store'), $this->validPromotionData([
                'type' => 1,
                'value' => 101,
            ]));

        $percentResponse->assertRedirect()
            ->assertSessionHasErrors([
                'value' => 'Mức giảm theo phần trăm không được vượt quá 100%.',
            ]);
        $this->assertDatabaseCount('promotions', 0);
    }

    public function test_admin_cannot_reduce_promotion_quantity_below_the_number_already_used(): void
    {
        $promotion = $this->createPromotion([
            'code' => 'PROMO025',
            'quantity' => 5,
            'used' => 4,
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.promotions.edit', $promotion))
            ->put(route('admin.promotions.update', $promotion), $this->validPromotionData([
                'quantity' => 3,
            ]));

        $response->assertRedirect()
            ->assertSessionHasErrors([
                'quantity' => 'Tổng số lượng không được nhỏ hơn số mã đã sử dụng.',
            ]);
        $this->assertDatabaseHas('promotions', [
            'id_promotion' => $promotion->id_promotion,
            'quantity' => 5,
            'used' => 4,
        ]);
    }

    public function test_admin_can_delete_a_promotion_referenced_by_an_order(): void
    {
        $promotion = $this->createPromotion(['code' => 'PROMO030']);
        $user = User::query()->create([
            'name' => 'Khách hàng',
            'email' => 'promotion-customer@example.test',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);
        $order = Order::query()->create([
            'id_user' => $user->id_user,
            'customer_name' => 'Khách hàng',
            'customer_phone' => '0900000000',
            'customer_address' => 'TP. Hồ Chí Minh',
            'id_promotion' => $promotion->id_promotion,
            'total_price' => 25000,
            'status' => Order::STATUS_PENDING,
            'method' => 1,
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->delete(route('admin.promotions.destroy', $promotion));

        $response->assertRedirect(route('admin.promotions.index'))
            ->assertSessionHas('success', 'Đã xóa mã khuyến mãi PROMO030.');

        $this->assertDatabaseMissing('promotions', ['id_promotion' => $promotion->id_promotion]);
        $this->assertDatabaseHas('orders', [
            'id_order' => $order->id_order,
            'id_promotion' => null,
        ]);
    }

    public function test_non_admin_cannot_access_promotion_management(): void
    {
        $this->withSession(['user_role' => 2])
            ->get(route('admin.promotions.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, int|string|Carbon>  $attributes
     */
    private function createPromotion(array $attributes = []): Promotion
    {
        return Promotion::query()->create(array_merge([
            'code' => 'PROMO001',
            'name' => 'Mã thử nghiệm',
            'type' => 2,
            'value' => 10000,
            'min_order_value' => 50000,
            'quantity' => 100,
            'used' => 0,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'status' => 1,
        ], $attributes));
    }

    /**
     * @param  array<string, int|string>  $overrides
     * @return array<string, int|string>
     */
    private function validPromotionData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Khuyến mãi mới',
            'type' => 2,
            'value' => 10000,
            'min_order_value' => 50000,
            'quantity' => 100,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => 1,
        ], $overrides);
    }
}
