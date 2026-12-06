<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BankTransferPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_displays_the_qr_and_creates_an_unpaid_bank_transfer_order(): void
    {
        $customer = $this->createUser(0);
        $category = DB::table('categories')->insertGetId(['name' => 'Món ăn', 'status' => 1]);
        $product = DB::table('products')->insertGetId([
            'id_category' => $category,
            'name' => 'Gà rán',
            'price' => 50000,
            'description' => 'Gà rán',
            'image' => 'products/ga.jpg',
            'is_active' => 1,
        ]);
        DB::table('carts')->insert(['id_user' => $customer->id_user, 'id_product' => $product, 'quantity' => 1]);

        $imageUrl = asset('storage/products/ga.jpg');
        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('src="'.$imageUrl.'"', false);

        $this->get(route('cart.checkout'))
            ->assertOk()
            ->assertSee('src="'.$imageUrl.'"', false)
            ->assertSee(asset('payment-qr.jpg'));
        $response = $this->post(route('cart.place-order'), [
            'customer_name' => $customer->name,
            'customer_phone' => '0900000000',
            'customer_address' => '123 Đường ABC',
            'method' => Order::PAYMENT_BANK_TRANSFER,
        ]);

        $order = $customer->orders()->sole();
        $response->assertRedirect(route('customer.orders.show', $order));
        $this->assertNull($order->paid_at);
        $this->get(route('customer.orders.show', $order))
            ->assertSee('Chờ xác nhận thanh toán')
            ->assertSee('src="'.$imageUrl.'"', false)
            ->assertSee('Nội dung chuyển khoản')
            ->assertSee(asset('payment-qr.jpg'));
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function test_operator_can_confirm_transfer_without_changing_delivery_status(int $role): void
    {
        $customer = $this->createUser(0);
        $operator = $this->createUser($role);
        $order = $this->createOrder($customer);
        $this->withSession(['user_id' => $operator->id_user, 'user_role' => $role])
            ->get(route('admin.orders.show', $order))
            ->assertSee('Xác nhận đã nhận thanh toán');

        $this->travel(5)->minutes();
        $this->patch(route('admin.orders.confirm-payment', $order))
            ->assertRedirect(route('admin.orders.show', $order));
        $order->refresh();
        $this->assertNotNull($order->paid_at);
        $this->assertTrue($order->paid_at->gt($order->created_at));
        $this->assertSame($operator->id_user, (int) $order->payment_confirmed_by);
        $this->assertSame(Order::STATUS_PENDING, $order->status);

        $this->travel(1)->minutes();
        $this->patch(route('admin.orders.confirm-payment', $order))->assertSessionHas('success');
        $this->assertEquals($order->paid_at, $order->fresh()->paid_at);

        $this->get(route('admin.orders.show', $order))
            ->assertSeeInOrder([
                '<strong class="payment-status-text">Đã thanh toán</strong>',
                '<time class="od-payment-time" datetime="'.$order->created_at->toAtomString().'">',
                $order->created_at->format('d/m/Y H:i'),
                'Cập nhật lần cuối:',
            ], false)
            ->assertDontSee('Xác nhận đã nhận thanh toán');
        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->getJson(route('customer.orders.status', $order))
            ->assertOk()
            ->assertJsonPath('paymentPaid', true);
    }

    public function test_customer_cannot_confirm_a_transfer_even_for_their_own_order(): void
    {
        $customer = $this->createUser(0);
        $order = $this->createOrder($customer);

        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->patch(route('admin.orders.confirm-payment', $order))->assertForbidden();
        $this->assertNull($order->fresh()->paid_at);
    }

    #[TestWith([1, Order::STATUS_PENDING])]
    #[TestWith([Order::PAYMENT_BANK_TRANSFER, Order::STATUS_CANCELLED])]
    public function test_cash_or_cancelled_orders_cannot_be_confirmed_as_bank_transfers(int $method, int $status): void
    {
        $order = $this->createOrder($this->createUser(0), $method, $status);
        $staff = $this->createUser(2);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->patch(route('admin.orders.confirm-payment', $order))->assertSessionHas('error');
        $this->assertNull($order->fresh()->paid_at);
    }

    private function createUser(int $role): User
    {
        return User::query()->create([
            'name' => "Test user {$role}",
            'email' => "user{$role}@example.test",
            'password' => 'test-password',
            'role' => $role,
        ]);
    }

    private function createOrder(User $customer, int $method = Order::PAYMENT_BANK_TRANSFER, int $status = Order::STATUS_PENDING): Order
    {
        return $customer->orders()->create([
            'customer_name' => $customer->name,
            'customer_phone' => '0900000000',
            'customer_address' => '123 Đường ABC',
            'total_price' => 50000,
            'status' => $status,
            'method' => $method,
        ]);
    }
}
