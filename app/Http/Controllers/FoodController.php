<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FoodController extends Controller
{
    // ==================== DANH SÁCH MÓN ĂN ====================

    public function index(Request $request)
    {
        $query = Product::query();

        // Lọc danh mục
        if ($request->filled('category')) {

            $query->where(
                'id_category',
                $request->input('category')
            );

        }

        // Tìm kiếm món ăn
        if ($request->filled('search')) {

            $keyword = trim(
                $request->input('search')
            );

            $query->where(
                'name',
                'like',
                '%'.$keyword.'%'
            );
        }

        // Lấy danh sách món ăn
        $foods = $query->get();

        // ==================== FLASH SALE ĐANG DIỄN RA ====================

        $flashSaleFoods = $foods
            ->filter(function (Product $product) {

                return $product->isFlashSaleActive();

            })
            ->sortBy('flash_sale_end_time')
            ->values();

        // Thời gian kết thúc gần nhất
        $flashSaleEndTime = $flashSaleFoods->first()
            ?->flash_sale_end_time
            ?->toIso8601String();

        // ==================== FLASH SALE SẮP DIỄN RA ====================

        $upcomingFlashSaleFoods = $foods
            ->filter(function (Product $product) {

                return $product->isFlashSaleUpcoming();

            })
            ->sortBy('flash_sale_start_time')
            ->values();

        // Thời gian bắt đầu gần nhất
        $nextFlashSaleStartTime =
            $upcomingFlashSaleFoods->first()
                ?->flash_sale_start_time
                ?->toIso8601String();

        // ==================== BANNER ====================

        $dbBanners = Banner::query()
            ->where('status', 1)
            ->orderBy('id_banner')
            ->pluck('image')
            ->map(function (string $image): string {

                return Str::startsWith(
                    $image,
                    ['http://', 'https://']
                )
                    ? $image
                    : Storage::disk('public')->url($image);

            })
            ->all();

        // ==================== TRUYỀN DỮ LIỆU ====================

        return view('food.index', compact(
            'foods',
            'dbBanners',
            'flashSaleFoods',
            'flashSaleEndTime',
            'upcomingFlashSaleFoods',
            'nextFlashSaleStartTime'
        ));
    }

    // ==================== CHI TIẾT MÓN ĂN ====================

    public function showDetail(int $id)
    {
        $food = Product::query()->find($id);

        if (! $food) {

            abort(404, 'Không tìm thấy món ăn');

        }

        return view('food.detail', compact('food'));
    }
}
