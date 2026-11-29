<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FoodController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('category')) {
            $query->where('id_category', $request->input('category'));
        }

        if ($request->filled('search')) {
            $keyword = $request->input('search');
            $query->where('name', 'like', '%'.$keyword.'%');
        }

        $foods = $query->get();
        $flashSaleFoods = $foods
            ->filter(fn (Product $product): bool => $product->isFlashSaleActive())
            ->values();
        $flashSaleEndTime = $flashSaleFoods->first()?->flash_sale_end_time?->toIso8601String();
        $dbBanners = Banner::query()
            ->where('status', 1)
            ->orderBy('id_banner')
            ->pluck('image')
            ->map(fn (string $image): string => Str::startsWith($image, ['http://', 'https://'])
                ? $image
                : Storage::disk('public')->url($image))
            ->all();

        return view('food.index', compact('foods', 'dbBanners', 'flashSaleFoods', 'flashSaleEndTime'));
    }

    public function showDetail(int $id)
    {
        $food = Product::query()->find($id);

        if (! $food) {
            abort(404, 'Không tìm thấy món ăn');
        }

        return view('food.detail', compact('food'));
    }
}
