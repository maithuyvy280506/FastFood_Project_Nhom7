<?php

namespace Tests\Feature;

use App\Models\Banner;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBannerManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_view_the_banner_management_page(): void
    {
        $banner = Banner::query()->create([
            'image' => 'https://cdn.example.test/banner.jpg',
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('DANH SÁCH BANNER ĐANG HIỂN THỊ')
            ->assertSee('https://cdn.example.test/banner.jpg')
            ->assertSee('Quản lý Banner')
            ->assertSee('Quản lý món ăn')
            ->assertSee('Quản lý Flash Sale');

        $this->assertModelExists($banner);
    }

    public function test_admin_can_add_a_banner_from_a_url(): void
    {
        $response = $this->withSession(['user_role' => 1])
            ->post(route('admin.banners.store'), [
                'image_url' => 'https://cdn.example.test/promo.jpg',
            ]);

        $response->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('success', 'Đã thêm banner thành công.');

        $this->assertDatabaseHas('banners', [
            'image' => 'https://cdn.example.test/promo.jpg',
            'status' => 1,
        ]);
    }

    public function test_admin_can_upload_a_banner_and_the_customer_page_displays_it(): void
    {
        Storage::fake('public');

        $response = $this->withSession(['user_role' => 1])
            ->post(route('admin.banners.store'), [
                'image_file' => UploadedFile::fake()->image('promo.webp'),
            ]);

        $response->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('success', 'Đã thêm banner thành công.');

        $banner = Banner::query()->firstOrFail();
        $this->assertDatabaseHas('banners', [
            'id_banner' => $banner->id_banner,
            'status' => 1,
        ]);
        Storage::disk('public')->assertExists($banner->image);

        $this->get('/foods')
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($banner->image));
    }

    public function test_banner_creation_requires_a_valid_http_url_or_image(): void
    {
        $invalidUrlResponse = $this->withSession(['user_role' => 1])
            ->from(route('admin.banners.index'))
            ->post(route('admin.banners.store'), [
                'image_url' => 'javascript:alert(1)',
            ]);

        $invalidUrlResponse->assertRedirect(route('admin.banners.index'))
            ->assertSessionHasErrors(['image_url' => 'URL banner phải là liên kết HTTP hoặc HTTPS hợp lệ.']);

        $invalidFileResponse = $this->withSession(['user_role' => 1])
            ->from(route('admin.banners.index'))
            ->post(route('admin.banners.store'), [
                'image_file' => UploadedFile::fake()->createWithContent('banner.txt', 'not an image'),
            ]);

        $invalidFileResponse->assertRedirect(route('admin.banners.index'))
            ->assertSessionHasErrors(['image_file' => 'Tệp tải lên phải là ảnh hợp lệ.']);

        $this->assertDatabaseCount('banners', 0);
    }

    public function test_banner_creation_rejects_both_sources_at_once(): void
    {
        $response = $this->withSession(['user_role' => 1])
            ->from(route('admin.banners.index'))
            ->post(route('admin.banners.store'), [
                'image_url' => 'https://cdn.example.test/promo.jpg',
                'image_file' => UploadedFile::fake()->image('promo.jpg'),
            ]);

        $response->assertRedirect(route('admin.banners.index'))
            ->assertSessionHasErrors([
                'image_url' => 'Chỉ chọn URL hoặc tải ảnh lên, không chọn cả hai.',
                'image_file' => 'Chỉ chọn URL hoặc tải ảnh lên, không chọn cả hai.',
            ]);

        $this->assertDatabaseCount('banners', 0);
    }

    public function test_admin_can_delete_a_url_banner(): void
    {
        $banner = Banner::query()->create([
            'image' => 'https://cdn.example.test/promo.jpg',
            'status' => 1,
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->delete(route('admin.banners.destroy', $banner));

        $response->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('success', 'Đã xóa banner thành công.');

        $this->assertDatabaseMissing('banners', ['id_banner' => $banner->id_banner]);

        $this->get('/foods')
            ->assertOk()
            ->assertDontSee('https://cdn.example.test/promo.jpg')
            ->assertDontSee('https://intphcm.com/data/upload/poster-tra-sua-dac-sac.jpg');
    }

    public function test_admin_can_delete_an_uploaded_banner_and_its_file(): void
    {
        Storage::fake('public');
        $image = 'banners/promo.jpg';
        Storage::disk('public')->put($image, 'image contents');
        $banner = Banner::query()->create([
            'image' => $image,
            'status' => 1,
        ]);

        $response = $this->withSession(['user_role' => 1])
            ->delete(route('admin.banners.destroy', $banner));

        $response->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('success', 'Đã xóa banner thành công.');

        $this->assertDatabaseMissing('banners', ['id_banner' => $banner->id_banner]);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_non_admin_cannot_manage_banners(): void
    {
        $this->withSession(['user_role' => 2])
            ->get(route('admin.banners.index'))
            ->assertForbidden();
    }
}
