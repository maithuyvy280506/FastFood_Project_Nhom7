<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_product_list_is_paginated_and_can_be_filtered(): void
    {
        $categoryId = $this->createCategory();
        foreach (range(1, 24) as $number) {
            $this->createProduct($categoryId, [
                'name' => 'Món ăn '.$number,
                'is_active' => $number % 2,
            ]);
        }

        $response = $this->withSession(['user_role' => 1])
            ->get(route('admin.products.index', ['search' => 'Món ăn', 'status' => '1']));

        $response->assertOk()
            ->assertViewHas('products', fn ($products): bool => $products->total() === 12 && $products->count() === 10)
            ->assertSee('Món ăn 23')
            ->assertDontSee('Món ăn 4');
    }

    public function test_admin_can_create_a_product_with_an_uploaded_image(): void
    {
        Storage::fake('public');
        $categoryId = $this->createCategory();

        $response = $this->withSession(['user_role' => 1])
            ->post(route('admin.products.store'), [
                'name' => 'Burger gà',
                'price' => 49000,
                'description' => 'Burger gà giòn',
                'id_category' => $categoryId,
                'is_active' => '1',
                'image' => UploadedFile::fake()->image('burger.jpg'),
            ]);

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', 'Đã thêm món ăn thành công.');

        $this->assertDatabaseHas('products', [
            'name' => 'Burger gà',
            'price' => 49000,
            'id_category' => $categoryId,
            'is_active' => 1,
        ]);

        $product = Product::query()->where('name', 'Burger gà')->firstOrFail();
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_product_creation_rejects_an_invalid_image_upload(): void
    {
        $categoryId = $this->createCategory();

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Ảnh không hợp lệ',
                'price' => 25000,
                'id_category' => $categoryId,
                'is_active' => '1',
                'image' => UploadedFile::fake()->createWithContent('menu.txt', 'not an image'),
            ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['image' => 'Tệp tải lên phải là ảnh hợp lệ.']);

        $this->assertDatabaseMissing('products', ['name' => 'Ảnh không hợp lệ']);
    }

    public function test_admin_can_update_product_details_without_replacing_the_image(): void
    {
        $categoryId = $this->createCategory('Món chính');
        $newCategoryId = $this->createCategory('Đồ uống');
        $product = $this->createProduct($categoryId, [
            'name' => 'Burger cũ',
            'image' => 'https://example.test/burger.jpg',
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->put(route('admin.products.update', $product), [
                'name' => 'Burger mới',
                'price' => 52000,
                'description' => 'Đã cập nhật',
                'id_category' => $newCategoryId,
                'is_active' => '0',
            ]);

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', 'Đã cập nhật món ăn thành công.');

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'name' => 'Burger mới',
            'price' => 52000,
            'id_category' => $newCategoryId,
            'is_active' => 0,
            'image' => 'https://example.test/burger.jpg',
        ]);
    }

    public function test_admin_can_change_product_availability(): void
    {
        $product = $this->createProduct($this->createCategory(), ['is_active' => 1]);

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.update-status', $product), ['is_active' => '0']);

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', 'Đã cập nhật trạng thái món ăn.');

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'is_active' => 0,
        ]);
    }

    public function test_product_availability_rejects_an_invalid_status(): void
    {
        $product = $this->createProduct($this->createCategory(), ['is_active' => 1]);

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.update-status', $product), ['is_active' => '2']);

        $response->assertRedirect()
            ->assertSessionHasErrors(['is_active' => 'Trạng thái món ăn không hợp lệ.']);

        $this->assertDatabaseHas('products', [
            'id_product' => $product->id_product,
            'is_active' => 1,
        ]);
    }

    public function test_admin_cannot_delete_a_product_used_in_a_cart(): void
    {
        $product = $this->createProduct($this->createCategory());
        $user = User::query()->create([
            'name' => 'Khách hàng',
            'email' => 'customer@example.test',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);
        Cart::query()->create([
            'id_user' => $user->id_user,
            'id_product' => $product->id_product,
            'quantity' => 1,
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.products.index'))
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error', 'Không thể xóa món đã có trong giỏ hàng hoặc đơn hàng. Hãy chuyển trạng thái sang “Hết hàng”.');

        $this->assertDatabaseHas('products', ['id_product' => $product->id_product]);
    }

    public function test_admin_cannot_delete_a_product_used_in_an_order(): void
    {
        $product = $this->createProduct($this->createCategory());
        $user = User::query()->create([
            'name' => 'Khách hàng',
            'email' => 'order-customer@example.test',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);
        $order = Order::query()->create([
            'id_user' => $user->id_user,
            'customer_name' => 'Khách hàng',
            'customer_phone' => '0900000000',
            'customer_address' => 'TP. Hồ Chí Minh',
            'total_price' => 25000,
            'status' => Order::STATUS_PENDING,
            'method' => 1,
        ]);
        OrderDetail::query()->create([
            'id_order' => $order->id_order,
            'id_product' => $product->id_product,
            'quantity' => 1,
            'price' => 25000,
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.products.index'))
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('error', 'Không thể xóa món đã có trong giỏ hàng hoặc đơn hàng. Hãy chuyển trạng thái sang “Hết hàng”.');

        $this->assertDatabaseHas('products', ['id_product' => $product->id_product]);
    }

    public function test_admin_can_delete_an_unused_product_and_its_uploaded_image(): void
    {
        Storage::fake('public');
        $image = 'products/burger.jpg';
        Storage::disk('public')->put($image, 'image contents');
        $product = $this->createProduct($this->createCategory(), ['image' => $image]);

        $response = $this->withSession(['user_role' => 1])
            ->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success', 'Đã xóa món ăn thành công.');

        $this->assertDatabaseMissing('products', ['id_product' => $product->id_product]);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_staff_can_view_product_management_but_customer_cannot(): void
    {
        $this->withSession(['user_role' => 2])
            ->get(route('admin.products.index'))
            ->assertOk();

        $this->withSession(['user_role' => 0])
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    private function createCategory(string $name = 'Món chính'): int
    {
        return (int) DB::table('categories')->insertGetId([
            'name' => $name,
            'status' => 1,
        ]);
    }

    /**
     * @param  array<string, int|string|null>  $attributes
     */
    private function createProduct(int $categoryId, array $attributes = []): Product
    {
        return Product::query()->create(array_merge([
            'id_category' => $categoryId,
            'name' => 'Món thử nghiệm',
            'price' => 25000,
            'description' => null,
            'image' => 'https://example.test/food.jpg',
            'is_active' => 1,
        ], $attributes));
    }
}
