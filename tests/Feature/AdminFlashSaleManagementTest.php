<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminFlashSaleManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_flash_sale_page_lists_only_available_products_for_selection(): void
    {
        $availableProduct = $this->createProduct('Món còn hàng');
        $this->createProduct('Món hết hàng', 50000, 0);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.flash-sales.index'))
            ->assertOk()
            ->assertSee('CẤU HÌNH FLASH SALE')
            ->assertSee('Món còn hàng')
            ->assertDontSee('Món hết hàng')
            ->assertSee('Quản lý Flash Sale');

        $this->assertModelExists($availableProduct);
    }

    public function test_admin_can_schedule_a_percentage_flash_sale(): void
    {
        $product = $this->createProduct('Burger', 120000);
        $startTime = now()->addHour()->startOfMinute();
        $endTime = $startTime->copy()->addHour();

        $response = $this->withSession(['user_role' => 1])
            ->post(route('admin.flash-sales.store'), [
                'product_id' => $product->id_product,
                'flash_sale_type' => '1',
                'flash_sale_value' => '25',
                'flash_sale_start_time' => $startTime->format('Y-m-d\TH:i'),
                'flash_sale_end_time' => $endTime->format('Y-m-d\TH:i'),
            ]);

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHas('success', 'Đã tạo Flash Sale thành công.');

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'isFlashSale' => 1,
            'flash_sale_type' => 1,
            'flash_sale_value' => 25,
            'flash_sale_start_time' => $startTime->format('Y-m-d H:i:s'),
            'flash_sale_end_time' => $endTime->format('Y-m-d H:i:s'),
        ]);
    }

    public function test_admin_can_schedule_a_fixed_amount_flash_sale(): void
    {
        $product = $this->createProduct('Món giảm giá tiền mặt', 80000);
        $startTime = now()->addHour()->startOfMinute();
        $endTime = $startTime->copy()->addHour();

        $response = $this->withSession(['user_role' => 1])
            ->post(route('admin.flash-sales.store'), $this->validPayload($product, [
                'flash_sale_type' => '2',
                'flash_sale_value' => '15000',
                'flash_sale_start_time' => $startTime->format('Y-m-d\TH:i'),
                'flash_sale_end_time' => $endTime->format('Y-m-d\TH:i'),
            ]));

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHas('success', 'Đã tạo Flash Sale thành công.');

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'isFlashSale' => 1,
            'flash_sale_type' => 2,
            'flash_sale_value' => 15000,
        ]);
    }

    public function test_admin_cannot_create_a_flash_sale_while_another_is_active(): void
    {
        $activeProduct = $this->createProduct('Flash Sale hiện tại', 60000, 1, [
            'isFlashSale' => true,
            'flash_sale_start_time' => now()->subHour(),
            'flash_sale_end_time' => now()->addHour(),
            'flash_sale_type' => 1,
            'flash_sale_value' => 10,
        ]);
        $newProduct = $this->createProduct('Flash Sale mới');

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.flash-sales.index'))
            ->post(route('admin.flash-sales.store'), $this->validPayload($newProduct));

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHasErrors([
                'flash_sale' => 'Đang có Flash Sale diễn ra. Vui lòng chờ chương trình kết thúc trước khi tạo mới.',
            ]);

        $this->assertDatabaseHas('products', [
            'id_product' => $activeProduct->id_product,
            'isFlashSale' => 1,
        ]);
        $this->assertDatabaseHas('products', [
            'id_product' => $newProduct->id_product,
            'isFlashSale' => 0,
        ]);
    }

    public function test_admin_cannot_schedule_a_flash_sale_that_overlaps_an_existing_window(): void
    {
        $existingProduct = $this->createProduct('Flash Sale đã đặt', 60000, 1, [
            'isFlashSale' => true,
            'flash_sale_start_time' => now()->addHours(2),
            'flash_sale_end_time' => now()->addHours(4),
            'flash_sale_type' => 1,
            'flash_sale_value' => 10,
        ]);
        $newProduct = $this->createProduct('Flash Sale bị trùng');
        $startTime = now()->addHours(3)->startOfMinute();
        $endTime = now()->addHours(5)->startOfMinute();

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.flash-sales.index'))
            ->post(route('admin.flash-sales.store'), $this->validPayload($newProduct, [
                'flash_sale_start_time' => $startTime->format('Y-m-d\TH:i'),
                'flash_sale_end_time' => $endTime->format('Y-m-d\TH:i'),
            ]));

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHasErrors([
                'flash_sale' => 'Khung giờ đã chọn trùng với một Flash Sale khác.',
            ]);

        $this->assertDatabaseHas('products', [
            'id_product' => $existingProduct->id_product,
            'isFlashSale' => 1,
        ]);
        $this->assertDatabaseHas('products', [
            'id_product' => $newProduct->id_product,
            'isFlashSale' => 0,
        ]);
    }

    public function test_admin_cannot_select_an_unavailable_product(): void
    {
        $product = $this->createProduct('Món hết hàng', 50000, 0);

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.flash-sales.index'))
            ->post(route('admin.flash-sales.store'), $this->validPayload($product));

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHasErrors([
                'product_id' => 'Món ăn không tồn tại hoặc đang hết hàng.',
            ]);

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'isFlashSale' => 0,
        ]);
    }

    public function test_flash_sale_rejects_a_percentage_above_one_hundred(): void
    {
        $product = $this->createProduct('Món giảm quá mức');

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.flash-sales.index'))
            ->post(route('admin.flash-sales.store'), $this->validPayload($product, [
                'flash_sale_value' => '101',
            ]));

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHasErrors([
                'flash_sale_value' => 'Mức giảm theo phần trăm không được vượt quá 100%.',
            ]);

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'isFlashSale' => 0,
        ]);
    }

    public function test_fixed_discount_cannot_exceed_the_product_price(): void
    {
        $product = $this->createProduct('Món giảm theo tiền', 50000);

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.flash-sales.index'))
            ->post(route('admin.flash-sales.store'), $this->validPayload($product, [
                'flash_sale_type' => '2',
                'flash_sale_value' => '50001',
            ]));

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHasErrors([
                'flash_sale_value' => 'Số tiền giảm không được lớn hơn giá món ăn.',
            ]);

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'isFlashSale' => 0,
        ]);
    }

    public function test_flash_sale_end_time_must_be_after_its_start_time(): void
    {
        $product = $this->createProduct('Món sai khung giờ');
        $startTime = now()->addHour()->startOfMinute();

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.flash-sales.index'))
            ->post(route('admin.flash-sales.store'), $this->validPayload($product, [
                'flash_sale_start_time' => $startTime->format('Y-m-d\TH:i'),
                'flash_sale_end_time' => $startTime->copy()->subMinute()->format('Y-m-d\TH:i'),
            ]));

        $response->assertRedirect(route('admin.flash-sales.index'))
            ->assertSessionHasErrors([
                'flash_sale_end_time' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
            ]);

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'isFlashSale' => 0,
        ]);
    }

    public function test_active_flash_sale_price_is_shown_on_food_listing_and_detail_pages(): void
    {
        $product = $this->createProduct('Burger giảm giá', 120000, 1, [
            'isFlashSale' => true,
            'flash_sale_start_time' => now()->subHour(),
            'flash_sale_end_time' => now()->addHour(),
            'flash_sale_type' => 1,
            'flash_sale_value' => 25,
        ]);

        $this->get('/foods')
            ->assertOk()
            ->assertSee('25%')
            ->assertSee('120.000đ')
            ->assertSee('90.000đ');

        $this->get('/foods/'.$product->id_product)
            ->assertOk()
            ->assertSee('90.000đ');
    }

    public function test_active_fixed_discount_is_applied_to_the_displayed_price(): void
    {
        $this->createProduct('Món giảm tiền', 120000, 1, [
            'isFlashSale' => true,
            'flash_sale_start_time' => now()->subHour(),
            'flash_sale_end_time' => now()->addHour(),
            'flash_sale_type' => 2,
            'flash_sale_value' => 30000,
        ]);

        $this->get('/foods')
            ->assertOk()
            ->assertSee('30.000đ')
            ->assertSee('120.000đ')
            ->assertSee('90.000đ');
    }

    public function test_flash_sale_discount_is_inactive_outside_its_scheduled_window(): void
    {
        $this->createProduct('Flash Sale sắp tới', 80000, 1, [
            'isFlashSale' => true,
            'flash_sale_start_time' => now()->addHour(),
            'flash_sale_end_time' => now()->addHours(2),
            'flash_sale_type' => 1,
            'flash_sale_value' => 25,
        ]);
        $this->createProduct('Flash Sale đã hết hạn', 60000, 1, [
            'isFlashSale' => true,
            'flash_sale_start_time' => now()->subHours(2),
            'flash_sale_end_time' => now()->subHour(),
            'flash_sale_type' => 2,
            'flash_sale_value' => 10000,
        ]);

        $this->get('/foods')
            ->assertOk()
            ->assertDontSee('Flash Sale Trong')
            ->assertSee('80.000đ')
            ->assertSee('60.000đ');
    }

    public function test_non_admin_cannot_manage_flash_sales(): void
    {
        $this->withSession(['user_role' => 2])
            ->get(route('admin.flash-sales.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, int|string>  $overrides
     * @return array<string, int|string>
     */
    private function validPayload(Product $product, array $overrides = []): array
    {
        $startTime = now()->addHour()->startOfMinute();

        return array_merge([
            'product_id' => $product->id_product,
            'flash_sale_type' => '1',
            'flash_sale_value' => '20',
            'flash_sale_start_time' => $startTime->format('Y-m-d\TH:i'),
            'flash_sale_end_time' => $startTime->copy()->addHour()->format('Y-m-d\TH:i'),
        ], $overrides);
    }

    /**
     * @param  array<string, int|string|bool|Carbon|null>  $attributes
     */
    private function createProduct(
        string $name,
        int $price = 50000,
        int $isActive = 1,
        array $attributes = [],
    ): Product {
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Danh mục',
            'status' => 1,
        ]);

        return Product::query()->create(array_merge([
            'id_category' => $categoryId,
            'name' => $name,
            'price' => $price,
            'image' => 'https://example.test/food.jpg',
            'is_active' => $isActive,
        ], $attributes));
    }
}
