<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BankTransferPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_displays_an_order_specific_qr_and_reports_success_after_sepay_confirms(): void
    {
        $this->configureSePay();
        $customer = $this->createUser(0);
        $customer->saved_vouchers = ['QR5000'];
        $customer->save();
        $promotionId = DB::table('promotions')->insertGetId([
            'code' => 'QR5000',
            'name' => 'Giảm 5.000đ',
            'type' => 2,
            'value' => 5000,
            'min_order_value' => 0,
            'quantity' => 5,
            'used' => 0,
            'status' => 1,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
        ]);
        $category = DB::table('categories')->insertGetId(['name' => 'Món ăn', 'status' => 1]);
        $product = DB::table('products')->insertGetId([
            'id_category' => $category,
            'name' => 'Gà rán',
            'price' => 40000,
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

        $this->postJson(route('cart.promotion.apply'), ['promotion_id' => $promotionId])->assertOk();
        $this->get(route('cart.checkout'))
            ->assertOk()
            ->assertSee('src="'.$imageUrl.'"', false)
            ->assertSee('Quét mã VietQR với số tiền điền sẵn sau khi đặt hàng.')
            ->assertDontSee(asset('payment-qr.jpg'));
        $response = $this->post(route('cart.place-order'), [
            'customer_name' => $customer->name,
            'customer_phone' => '0900000000',
            'customer_address' => '123 Đường ABC',
            'method' => Order::PAYMENT_BANK_TRANSFER,
        ]);

        $order = $customer->orders()->sole();
        $response->assertRedirect(route('customer.orders.show', $order).'#bankTransferPayment');
        $this->assertSame(65000, $order->total_price);
        $this->assertSame($promotionId, (int) $order->id_promotion);
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->status);
        $this->assertNull($order->paid_at);
        $this->assertMatchesRegularExpression('/^'.$order->orderCode().'X[A-F0-9]{8}$/D', $order->paymentCode());
        $qrUrl = 'https://vietqr.app/img?acc=0012345678&bank=Vietcombank&amount=65000&des='.$order->paymentCode().'&template=qronly';
        $this->get(route('customer.orders.show', $order))
            ->assertSee('Chờ thanh toán')
            ->assertSee('Chờ xác nhận thanh toán')
            ->assertSee('src="'.$imageUrl.'"', false)
            ->assertSee('Nội dung chuyển khoản')
            ->assertSee($qrUrl)
            ->assertDontSee('<dialog id="paymentSuccessDialog"', false);

        $this->postSePayTransfer($order, ['code' => $order->orderCode()])->assertCreated()->assertExactJson(['success' => true]);

        $order->refresh();
        $this->assertNotNull($order->paid_at);
        $this->assertNull($order->payment_confirmed_by);
        $this->assertSame(92704, (int) $order->sepay_transaction_id);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->getJson(route('customer.orders.status', $order))->assertOk()->assertJsonPath('paymentPaid', true);
        $this->get(route('customer.orders.show', $order))
            ->assertSee('Thanh toán thành công')
            ->assertSee('Chờ xác nhận')
            ->assertSeeInOrder([
                '<dialog id="paymentSuccessDialog"',
                'Thanh toán thành công',
                'href="'.route('customer.orders.index').'"',
                'Xem lịch sử đơn hàng',
                'href="'.url('/foods').'"',
                'Về trang chủ',
                '</dialog>',
            ], false)
            ->assertDontSee($qrUrl);

        $admin = $this->createUser(1);
        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('SePay · Giao dịch #92704')
            ->assertSee('Nhận đơn')
            ->assertDontSee('Xác nhận đã nhận thanh toán');

        $this->patchJson(route('admin.orders.update-status', $order), ['status' => Order::STATUS_DELIVERING])
            ->assertUnprocessable();
        $this->patchJson(route('admin.orders.update-status', $order), ['status' => Order::STATUS_PREPARING])
            ->assertOk()->assertJsonPath('status', Order::STATUS_PREPARING);
    }

    public function test_bank_transfer_checkout_requires_a_configured_receiving_account(): void
    {
        config(['services.sepay.account_number' => null]);
        $customer = $this->createUser(0);

        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->post(route('cart.place-order'), [
                'customer_name' => $customer->name,
                'customer_phone' => '0900000000',
                'customer_address' => '123 Đường ABC',
                'method' => Order::PAYMENT_BANK_TRANSFER,
            ])->assertSessionHasErrors('method');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_webhook_rejects_missing_or_incorrect_api_keys(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0));

        $this->postSePayTransfer($order, [], [])->assertUnauthorized();
        $this->postSePayTransfer($order, [], ['Authorization' => 'Apikey incorrect'])->assertUnauthorized();
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_webhook_acknowledges_sepay_test_delivery_without_confirming_an_order(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0));

        $this->postSePayTransfer($order, ['id' => 0])->assertCreated()->assertExactJson(['success' => true]);

        $this->assertNull($order->fresh()->paid_at);
    }

    #[TestWith(['transferAmount', 49999])]
    #[TestWith(['transferAmount', 50001])]
    #[TestWith(['accountNumber', '9999999999'])]
    #[TestWith(['gateway', 'BIDV'])]
    #[TestWith(['transferType', 'out'])]
    #[TestWith(['content', 'DH999999'])]
    #[TestWith(['transactionDate', '2000-01-01 00:00:00'])]
    public function test_valid_webhook_leaves_unmatched_transfers_unpaid(string $field, int|string $value): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0));

        $this->postSePayTransfer($order, [$field => $value])->assertCreated()->assertExactJson(['success' => true]);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_webhook_cannot_pay_cash_orders(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0), method: 1);

        $this->postSePayTransfer($order)->assertCreated();
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_historical_bank_order_without_sepay_id_does_not_show_a_success_popup(): void
    {
        $customer = $this->createUser(0);
        $order = $this->createOrder($customer);
        $order->paid_at = now();
        $order->save();

        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->get(route('customer.orders.show', $order))
            ->assertSee('Đã thanh toán')
            ->assertDontSee('<dialog id="paymentSuccessDialog"', false);
    }

    public function test_cod_requires_customer_receipt_and_staff_cash_confirmation(): void
    {
        $customer = $this->createUser(0);
        $staff = $this->createUser(2);
        $order = $this->createOrder($customer, Order::PAYMENT_COD, Order::STATUS_AWAITING_RECEIPT);
        $cashConfirmation = ['action' => 'confirm_cod_payment'];
        $adminUpdate = route('admin.orders.update-status', $order);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->patchJson($adminUpdate, $cashConfirmation)->assertUnprocessable();
        $this->assertNull($order->fresh()->paid_at);
        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->post(route('customer.orders.confirm-receipt', $order))->assertSessionHas('success');
        $this->get(route('customer.orders.show', $order))->assertDontSee('<dialog id="paymentSuccessDialog"', false);
        $order->refresh();
        $this->assertSame(Order::STATUS_DELIVERED, $order->status);
        $this->assertNull($order->paid_at);
        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->patchJson($adminUpdate, $cashConfirmation)->assertOk();
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame($staff->id_user, (int) $order->fresh()->payment_confirmed_by);
        $this->assertNull($order->fresh()->sepay_transaction_id);
    }

    public function test_mysql_revenue_counts_only_received_and_paid_orders(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Revenue aggregation uses MySQL date expressions.');
        }

        $this->configureSePay();
        $customer = $this->createUser(0);
        $admin = $this->createUser(1);
        $staff = $this->createUser(2);
        $bank = $this->createOrder($customer, status: Order::STATUS_AWAITING_RECEIPT);
        $cancelled = $this->createOrder($customer, status: Order::STATUS_CANCELLED);
        $cod = $this->createOrder($customer, Order::PAYMENT_COD, Order::STATUS_AWAITING_RECEIPT);
        $range = ['from' => today()->toDateString(), 'to' => today()->toDateString()];
        $stats = route('admin.dashboard.stats', $range);

        $this->postSePayTransfer($bank)->assertCreated();
        $this->postSePayTransfer($cancelled, ['id' => 92705])->assertCreated();
        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
            ->getJson($stats)->assertOk()->assertJsonPath('stats.lifetime.revenue', 0);

        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->post(route('customer.orders.confirm-receipt', $bank))->assertSessionHas('success');
        $this->post(route('customer.orders.confirm-receipt', $cod))->assertSessionHas('success');
        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
            ->getJson($stats)->assertOk()->assertJsonPath('stats.lifetime.revenue', 50000);

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->patchJson(route('admin.orders.update-status', $cod), ['action' => 'confirm_cod_payment'])->assertOk();
        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
            ->getJson($stats)->assertOk()
            ->assertJsonPath('stats.revenue', 100000)
            ->assertJsonPath('stats.calendarWeek.weekly.0.revenue', 100000)
            ->assertJsonPath('stats.lifetime.revenue', 100000);
        $this->getJson(route('admin.dashboard.stats', $range + ['report' => 1]))
            ->assertOk()->assertJsonPath('report.revenue', 100000)->assertJsonCount(2, 'report.orders');
    }

    public function test_payment_arriving_after_cancellation_goes_to_refund_without_reopening_order(): void
    {
        $this->configureSePay();
        $customer = $this->createUser(0);
        $order = $this->createOrder($customer, status: Order::STATUS_CANCELLED);
        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->patch(route('customer.orders.payment-report', $order), ['payment_report_reference' => 'FT20261210002'])
            ->assertSessionHas('success');
        $this->assertFalse($order->fresh()->needsRefund());

        $this->postSePayTransfer($order)->assertCreated();

        $order->refresh();
        $this->assertTrue($order->needsRefund());
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
    }

    public function test_cancelled_paid_order_tracks_refund_until_admin_records_bank_reference(): void
    {
        $this->configureSePay();
        $customer = $this->createUser(0);
        $admin = $this->createUser(1);
        $staff = $this->createUser(2);
        $order = $this->createOrder($customer, status: Order::STATUS_AWAITING_PAYMENT);
        $updateUrl = route('admin.orders.update-status', $order);
        $refundUrl = route('admin.orders.confirm-refund', $order);
        $customerUrl = route('customer.orders.show', $order);
        $adminUrl = route('admin.orders.show', $order);

        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
            ->patchJson($updateUrl, ['status' => Order::STATUS_PREPARING])->assertUnprocessable();
        $this->postSePayTransfer($order)->assertCreated();

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
            ->get($adminUrl)->assertSee('SePay · Giao dịch #92704');
        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
            ->patch($updateUrl, ['status' => Order::STATUS_CANCELLED])->assertRedirect($adminUrl);
        $this->assertTrue($order->fresh()->needsRefund());
        $refundInput = ['refund_reference' => 'FT20261210001', 'refund_amount' => 50000, 'recipient_verified' => '1'];
        $this->patch($refundUrl, $refundInput)->assertSessionHas('error');

        $account = ['bank' => 'MB Bank', 'account_number' => '0012345678', 'account_holder' => 'NGUYEN VAN A'];
        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])->get($customerUrl)
            ->assertSee('Chờ hoàn tiền')->assertSee('Gửi tài khoản nhận hoàn tiền');
        $this->patch(route('customer.orders.refund-account', $order), $account)->assertRedirect($customerUrl.'#bankTransferPayment');
        $this->assertSame($account, $order->fresh()->refund_account);
        $this->assertStringNotContainsString($account['account_number'], (string) $order->fresh()->getRawOriginal('refund_account'));

        $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])->get($adminUrl)
            ->assertSee('Chờ hoàn tiền');
        $this->patch($refundUrl, $refundInput)->assertForbidden();

        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])->get($adminUrl)
            ->assertSee($account['account_number'])->assertSee('Hoàn tiền '.$order->orderCode());
        config(['refund_reconciliation.token' => 'test-read-token', 'refund_reconciliation.account' => '0012345678']);
        Http::preventStrayRequests();
        Http::fake([
            'https://my.sepay.vn/userapi/transactions/details/92704' => Http::response([
                'status' => 200,
                'transaction' => $this->apiCredit($order),
            ]),
            'https://my.sepay.vn/userapi/transactions/list?reference_number=FT20261210001*' => Http::response([
                'status' => 200,
                'transactions' => [[
                    'account_number' => '0012345678',
                    'reference_number' => 'FT20261210001',
                    'transaction_content' => 'Hoan tien '.$order->orderCode(),
                    'transaction_date' => now()->addMinute()->format('Y-m-d H:i:s'),
                    'amount_in' => '0.00',
                    'amount_out' => '50000.00',
                ]],
            ]),
        ]);
        $this->patch($refundUrl, $refundInput)->assertSessionHas('success');
        Http::assertSentCount(2);
        $order->refresh();
        $this->assertTrue($order->isRefunded());
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame('FT20261210001', $order->refund_reference);

        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->getJson(route('customer.orders.status', $order))->assertJsonPath('paymentStatus', 'Đã hoàn tiền');
        $this->get($customerUrl)->assertSee('Đã hoàn tiền')->assertDontSee('Thanh toán thành công');
    }

    public function test_replayed_sepay_transaction_cannot_pay_another_order(): void
    {
        $this->configureSePay();
        $customer = $this->createUser(0);
        $order = $this->createOrder($customer);
        $otherOrder = $this->createOrder($customer);

        $this->postSePayTransfer($order)->assertCreated();
        $paidAt = $order->fresh()->paid_at;
        $this->assertNotNull($paidAt);

        $this->travel(1)->minutes();
        $this->postSePayTransfer($order)->assertCreated();
        $this->postSePayTransfer($otherOrder)->assertCreated();

        $this->assertEquals($paidAt, $order->fresh()->paid_at);
        $this->assertNull($otherOrder->fresh()->paid_at);
    }

    public function test_webhook_matches_the_configured_virtual_account(): void
    {
        $this->configureSePay();
        config([
            'services.sepay.virtual_account' => 'VQR0001',
            'services.sepay.transfer_prefix' => 'SEVQR',
        ]);
        $customer = $this->createUser(0);
        $order = $this->createOrder($customer);
        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->get(route('customer.orders.show', $order))
            ->assertSee('acc=VQR0001&bank=Vietcombank&amount=50000&des=SEVQR%20'.$order->orderCode());

        $transfer = ['content' => 'SEVQR '.$order->orderCode()];
        $this->postSePayTransfer($order, $transfer)->assertCreated();
        $this->assertNull($order->fresh()->paid_at);

        $this->postSePayTransfer($order, $transfer + ['subAccount' => 'VQR0001'])->assertCreated();
        $this->assertNotNull($order->fresh()->paid_at);
    }

    #[TestWith([1])]
    #[TestWith([2])]
    public function test_operator_cannot_manually_confirm_bank_transfer(int $role): void
    {
        $this->configureSePay();
        $customer = $this->createUser(0);
        $operator = $this->createUser($role);
        $order = $this->createOrder($customer, status: Order::STATUS_AWAITING_PAYMENT);
        $this->withSession(['user_id' => $operator->id_user, 'user_role' => $role])
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertDontSee('Xác nhận đã nhận thanh toán');

        $this->patch('/admin/orders/'.$order->getKey().'/payment')->assertNotFound();
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_customer_payment_report_is_visible_to_admin_but_requires_a_sepay_transaction_to_confirm_payment(): void
    {
        $this->configureSePay();
        $customer = $this->createUser(0);
        $admin = $this->createUser(1);
        $order = $this->createOrder($customer, status: Order::STATUS_AWAITING_PAYMENT);
        $reportUrl = route('customer.orders.payment-report', $order);

        $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
            ->get(route('customer.orders.show', $order))->assertSee('Gửi yêu cầu tra soát');
        $this->patch($reportUrl, ['payment_report_reference' => 'FT12345678'])->assertSessionHas('success');
        $this->patch($reportUrl, ['payment_report_reference' => 'ANOTHER-REFERENCE'])->assertSessionHas('success');
        $this->assertSame('FT12345678', $order->fresh()->payment_report_reference);
        $this->getJson(route('customer.orders.status', $order))
            ->assertJsonPath('paymentPaid', false)
            ->assertJsonPath('status', Order::STATUS_AWAITING_PAYMENT)
            ->assertJsonPath('paymentStatus', 'Đang đối soát thanh toán');

        $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
            ->get(route('admin.orders.show', $order))->assertSee('FT12345678');

        $this->postSePayTransfer($order)->assertCreated();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertTrue($order->fresh()->isPaid());
    }

    public function test_customer_cannot_report_a_payment_for_another_customers_order(): void
    {
        $owner = $this->createUser(0);
        $otherCustomer = $this->createUser(0, 'second');
        $order = $this->createOrder($owner, status: Order::STATUS_AWAITING_PAYMENT);

        $this->withSession(['user_id' => $otherCustomer->id_user, 'user_role' => 0])
            ->patch(route('customer.orders.payment-report', $order), ['payment_report_reference' => 'FT12345678'])->assertNotFound();
        $this->assertNull($order->fresh()->payment_reported_at);
    }

    public function test_a_direct_transfer_matches_when_virtual_account_config_repeats_the_main_account(): void
    {
        $this->configureSePay();
        config(['services.sepay.virtual_account' => '0012345678']);
        $order = $this->createOrder($this->createUser(0), status: Order::STATUS_AWAITING_PAYMENT);

        $this->postSePayTransfer($order, ['subAccount' => 'OTHER-VA'])->assertCreated();
        $this->assertNull($order->fresh()->paid_at);
        $this->postSePayTransfer($order, ['subAccount' => '', 'id' => '92704', 'transferAmount' => '50000'])->assertCreated();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_new_payment_code_requires_the_whole_suffix_and_ignores_conflicting_codes(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0), status: Order::STATUS_AWAITING_PAYMENT);
        $other = $this->createOrder($this->createUser(0, '-other'));
        $order->sepay_payment_code = $order->orderCode().'X0123ABCD';
        $order->save();

        $this->postSePayTransfer($order, ['content' => $order->orderCode(), 'code' => $order->orderCode()])->assertCreated();
        $this->postSePayTransfer($order, ['content' => $order->orderCode().'X0123ABCE'])->assertCreated();
        $this->postSePayTransfer($order, ['code' => $other->orderCode()])->assertCreated();
        $this->assertNull($order->fresh()->paid_at);
        $this->assertNull($other->fresh()->paid_at);

        $this->postSePayTransfer($order, ['content' => '', 'code' => $order->paymentCode()])->assertCreated();
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_webhook_does_not_accept_a_legacy_provider_code_when_transfer_content_has_an_invalid_suffix(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0), status: Order::STATUS_AWAITING_PAYMENT);

        $this->postSePayTransfer($order, ['content' => $order->orderCode().'XWRONG', 'code' => $order->orderCode()])->assertCreated();
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_amount_mismatch_enters_review_and_a_correct_payment_preserves_an_advanced_order_status(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0), status: Order::STATUS_DELIVERING);

        $this->postSePayTransfer($order, ['transferAmount' => 51000, 'referenceCode' => 'FTREVIEW0001'])->assertCreated();
        $order->refresh();
        $this->assertNull($order->paid_at);
        $this->assertSame('Đang đối soát thanh toán', $order->paymentStatusLabel());
        $this->assertSame('FTREVIEW0001', $order->payment_report_reference);

        $this->postSePayTransfer($order, ['id' => 92705])->assertCreated();
        $order->refresh();
        $paidAt = $order->paid_at;
        $this->assertNotNull($paidAt);
        $this->assertSame(Order::STATUS_DELIVERING, $order->status);
        $this->travel(1)->minute();
        $this->postSePayTransfer($order, ['id' => 92705])->assertCreated();
        $this->assertEquals($paidAt, $order->fresh()->paid_at);
    }

    public function test_status_is_private_and_order_change_signal_is_available_to_admin_and_staff(): void
    {
        $this->configureSePay();
        $customer = $this->createUser(0);
        $order = $this->createOrder($customer, status: Order::STATUS_AWAITING_PAYMENT);
        $other = $this->createUser(0, '-other');
        $staff = $this->createUser(2);
        $admin = $this->createUser(1);
        $signal = tempnam(sys_get_temp_dir(), 'fastfood-orders-');
        config(['dashboard.events_enabled' => true, 'dashboard.signal_path' => $signal]);

        try {
            $this->withSession(['user_id' => $other->id_user, 'user_role' => 0])
                ->getJson(route('customer.orders.status', $order))->assertNotFound();
            $this->getJson(route('admin.orders.changes'))->assertForbidden();
            $this->withSession(['user_id' => $customer->id_user, 'user_role' => 0])
                ->getJson(route('customer.orders.status', $order))
                ->assertJsonPath('status', Order::STATUS_AWAITING_PAYMENT)
                ->assertJsonPath('paymentPaid', false);
            $this->withSession(['user_id' => $staff->id_user, 'user_role' => 2])
                ->getJson(route('admin.orders.changes'))->assertJsonPath('version', '');
            $this->postSePayTransfer($order)->assertCreated();
            $version = $this->getJson(route('admin.orders.changes'))->assertOk()->json('version');
            $this->assertNotEmpty($version);
            $this->get(route('admin.orders.index'))->assertSee('Đã thanh toán');
            $this->withSession(['user_id' => $admin->id_user, 'user_role' => 1])
                ->getJson(route('admin.orders.changes'))->assertJsonPath('version', $version);
            $this->get(route('admin.orders.show', $order))->assertSee('Nhận đơn');
            $this->postSePayTransfer($order)->assertCreated();
            $this->getJson(route('admin.orders.changes'))->assertJsonPath('version', $version);
        } finally {
            unlink($signal);
        }
    }

    public function test_reconciliation_reads_sepay_by_bank_reference_and_confirms_a_missed_transfer(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0), status: Order::STATUS_AWAITING_PAYMENT);
        config(['refund_reconciliation.token' => 'test-read-token']);
        Http::preventStrayRequests();
        Http::fake([
            'https://my.sepay.vn/userapi/transactions/list?reference_number=FTBANK4321*' => Http::response([
                'status' => 200,
                'transactions' => [$this->apiCredit($order)],
            ]),
        ]);

        $this->artisan('sepay:reconcile', ['--reference' => 'FTBANK4321'])->assertSuccessful();
        $this->artisan('sepay:reconcile', ['--reference' => 'FTBANK4321'])->assertFailed();
        Http::assertSentCount(1);
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertDatabaseHas('orders', ['id_order' => $order->getKey(), 'sepay_transaction_id' => 92704]);
    }

    public function test_reconciliation_rejects_outgoing_transactions_from_the_api(): void
    {
        $this->configureSePay();
        $order = $this->createOrder($this->createUser(0), status: Order::STATUS_AWAITING_PAYMENT);
        config(['refund_reconciliation.token' => 'test-read-token']);
        Http::preventStrayRequests();
        Http::fake([
            'https://my.sepay.vn/userapi/transactions/details/92704' => Http::response([
                'status' => 200,
                'transaction' => ['amount_in' => '0.00', 'amount_out' => '50000.00'] + $this->apiCredit($order),
            ]),
        ]);

        $this->artisan('sepay:reconcile', ['transaction' => '92704'])->assertFailed();
        Http::assertSentCount(1);
        $this->assertNull($order->fresh()->paid_at);
    }

    private function apiCredit(Order $order): array
    {
        return [
            'id' => '92704',
            'account_number' => '0012345678',
            'bank_brand_name' => 'Vietcombank',
            'sub_account' => '',
            'transaction_date' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
            'amount_in' => $order->total_price.'.00',
            'amount_out' => '0.00',
            'code' => $order->paymentCode(),
            'transaction_content' => 'THANH TOAN '.$order->paymentCode(),
            'reference_number' => 'FTBANK4321',
        ];
    }

    private function configureSePay(): void
    {
        config([
            'services.sepay.bank_code' => 'Vietcombank',
            'services.sepay.bank_gateway' => null,
            'services.sepay.account_number' => '0012345678',
            'services.sepay.virtual_account' => null,
            'services.sepay.transfer_prefix' => null,
            'services.sepay.webhook_api_key' => 'test-webhook-key',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  array<string, string>  $headers
     */
    private function postSePayTransfer(Order $order, array $overrides = [], array $headers = ['Authorization' => 'Apikey test-webhook-key']): TestResponse
    {
        return $this->postJson(route('webhooks.sepay'), $overrides + [
            'id' => 92704,
            'accountNumber' => '0012345678',
            'gateway' => 'Vietcombank',
            'content' => 'MBVCB. '.$order->paymentCode().' thanh toan',
            'transferType' => 'in',
            'transferAmount' => $order->total_price,
            'transactionDate' => now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
        ], $headers);
    }

    private function createUser(int $role, string $suffix = ''): User
    {
        return User::query()->create([
            'name' => "Test user {$role}",
            'email' => "user{$role}{$suffix}@example.test",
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
