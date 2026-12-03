<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AdminBannerController extends Controller
{
    public function index(): View
    {
        $banners = Banner::query()->orderByDesc('id_banner')->get();

        return view('admin.banners.index', compact('banners'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'image_url' => [
                'nullable',
                'required_without:image_file',
                'prohibits:image_file',
                'url:http,https',
                'max:2048',
            ],
            'image_file' => [
                'nullable',
                'required_without:image_url',
                'prohibits:image_url',
                'image',
                'mimes:jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'image_url.required_without' => 'Vui lòng nhập URL hoặc tải lên ảnh banner.',
            'image_url.prohibits' => 'Chỉ chọn URL hoặc tải ảnh lên, không chọn cả hai.',
            'image_url.url' => 'URL banner phải là liên kết HTTP hoặc HTTPS hợp lệ.',
            'image_url.max' => 'URL banner không được vượt quá 2048 ký tự.',
            'image_file.required_without' => 'Vui lòng nhập URL hoặc tải lên ảnh banner.',
            'image_file.prohibits' => 'Chỉ chọn URL hoặc tải ảnh lên, không chọn cả hai.',
            'image_file.image' => 'Tệp tải lên phải là ảnh hợp lệ.',
            'image_file.mimes' => 'Ảnh banner phải có định dạng JPG, PNG hoặc WebP.',
            'image_file.extensions' => 'Ảnh banner phải có đuôi JPG, JPEG, PNG hoặc WebP.',
            'image_file.max' => 'Ảnh banner không được lớn hơn 5 MB.',
        ]);

        $image = $validated['image_url'] ?? $this->storeBannerImage($validated['image_file']);

        Banner::query()->create([
            'image' => $image,
            'status' => 1,
        ]);

        return redirect()->route('admin.banners.index')->with('success', 'Đã thêm banner thành công.');
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $validated = $request->validate([
            'image_url' => [
                'nullable',
                'required_without:image_file',
                'prohibits:image_file',
                'url:http,https',
                'max:2048',
            ],
            'image_file' => [
                'nullable',
                'required_without:image_url',
                'prohibits:image_url',
                'image',
                'mimes:jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'image_url.required_without' => 'Vui lòng nhập URL hoặc tải lên ảnh banner mới.',
            'image_url.prohibits' => 'Chỉ chọn URL hoặc tải ảnh lên, không chọn cả hai.',
            'image_url.url' => 'URL banner phải là liên kết HTTP hoặc HTTPS hợp lệ.',
            'image_url.max' => 'URL banner không được vượt quá 2048 ký tự.',
            'image_file.required_without' => 'Vui lòng nhập URL hoặc tải lên ảnh banner mới.',
            'image_file.prohibits' => 'Chỉ chọn URL hoặc tải ảnh lên, không chọn cả hai.',
            'image_file.image' => 'Tệp tải lên phải là ảnh hợp lệ.',
            'image_file.mimes' => 'Ảnh banner phải có định dạng JPG, PNG hoặc WebP.',
            'image_file.extensions' => 'Ảnh banner phải có đuôi JPG, JPEG, PNG hoặc WebP.',
            'image_file.max' => 'Ảnh banner không được lớn hơn 5 MB.',
        ]);

        $oldImage = $banner->image;
        $newImage = $validated['image_url'] ?? $this->storeBannerImage($validated['image_file']);
        $banner->update(['image' => $newImage]);

        if ($oldImage !== $newImage && ! $this->deleteStoredBannerImage($oldImage)) {
            Log::warning('Unable to remove the replaced banner image.', [
                'banner_id' => $banner->id_banner,
                'image' => $oldImage,
            ]);
        }

        return redirect()->route('admin.banners.index')->with('success', 'Đã cập nhật banner thành công.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $image = $banner->image;
        $banner->delete();

        if (! $this->deleteStoredBannerImage($image)) {
            Log::warning('Unable to remove a deleted banner image.', [
                'banner_id' => $banner->id_banner,
                'image' => $image,
            ]);

            return redirect()->route('admin.banners.index')
                ->with('error', 'Đã xóa banner nhưng không thể dọn ảnh. Vui lòng kiểm tra lại kho ảnh.');
        }

        return redirect()->route('admin.banners.index')->with('success', 'Đã xóa banner thành công.');
    }

    private function storeBannerImage(UploadedFile $image): string
    {
        $path = $image->store('banners', 'public');

        if ($path === false) {
            throw new RuntimeException('Không thể lưu ảnh banner vào kho lưu trữ.');
        }

        return $path;
    }

    private function deleteStoredBannerImage(string $image): bool
    {
        if (! Str::startsWith($image, 'banners/') || str_contains($image, '..')) {
            return true;
        }

        return Storage::disk('public')->delete($image);
    }
}
