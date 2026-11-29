<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminFlashSaleController extends Controller
{
    public function index(): View
    {
        $availableProducts = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $flashSales = Product::query()
            ->join('categories', 'categories.id_category', '=', 'products.id_category')
            ->where('products.isFlashSale', true)
            ->select('products.*', 'categories.name as category_name')
            ->orderByDesc('products.flash_sale_start_time')
            ->get();
        $activeFlashSale = $flashSales->first(
            fn (Product $product): bool => $product->isFlashSaleActive(),
        );
        $defaultStartTime = now()->addMinutes(5)->format('Y-m-d\TH:i');
        $defaultEndTime = now()->addHour()->format('Y-m-d\TH:i');

        return view('admin.flash-sales.index', compact(
            'availableProducts',
            'flashSales',
            'activeFlashSale',
            'defaultStartTime',
            'defaultEndTime',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id_product')->where('is_active', true),
            ],
            'flash_sale_type' => ['required', 'integer', 'in:1,2'],
            'flash_sale_value' => ['required', 'integer', 'min:1'],
            'flash_sale_start_time' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after_or_equal:now',
            ],
            'flash_sale_end_time' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after:flash_sale_start_time',
            ],
        ], [
            'product_id.required' => 'Vui lòng chọn món ăn.',
            'product_id.exists' => 'Món ăn không tồn tại hoặc đang hết hàng.',
            'flash_sale_type.required' => 'Vui lòng chọn kiểu giảm giá.',
            'flash_sale_type.in' => 'Kiểu giảm giá không hợp lệ.',
            'flash_sale_value.required' => 'Vui lòng nhập giá trị giảm.',
            'flash_sale_value.integer' => 'Giá trị giảm phải là số nguyên.',
            'flash_sale_value.min' => 'Giá trị giảm phải lớn hơn 0.',
            'flash_sale_start_time.required' => 'Vui lòng chọn thời gian bắt đầu.',
            'flash_sale_start_time.date_format' => 'Thời gian bắt đầu không hợp lệ.',
            'flash_sale_start_time.after_or_equal' => 'Thời gian bắt đầu không được ở trong quá khứ.',
            'flash_sale_end_time.required' => 'Vui lòng chọn thời gian kết thúc.',
            'flash_sale_end_time.date_format' => 'Thời gian kết thúc không hợp lệ.',
            'flash_sale_end_time.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
        ]);

        $product = Product::query()
            ->whereKey($validated['product_id'])
            ->where('is_active', true)
            ->first();

        if ($product === null) {
            return back()
                ->withErrors(['product_id' => 'Món ăn không tồn tại hoặc đang hết hàng.'])
                ->withInput();
        }

        $discountType = (int) $validated['flash_sale_type'];
        $discountValue = (int) $validated['flash_sale_value'];

        if ($discountType === 1 && $discountValue > 100) {
            return back()
                ->withErrors(['flash_sale_value' => 'Mức giảm theo phần trăm không được vượt quá 100%.'])
                ->withInput();
        }

        if ($discountType === 2 && $discountValue > $product->price) {
            return back()
                ->withErrors(['flash_sale_value' => 'Số tiền giảm không được lớn hơn giá món ăn.'])
                ->withInput();
        }

        $startTime = CarbonImmutable::createFromFormat(
            'Y-m-d\TH:i',
            $validated['flash_sale_start_time'],
        );
        $endTime = CarbonImmutable::createFromFormat(
            'Y-m-d\TH:i',
            $validated['flash_sale_end_time'],
        );
        $now = now();

        $activeFlashSaleExists = Product::query()
            ->where('isFlashSale', true)
            ->whereNotNull('flash_sale_start_time')
            ->whereNotNull('flash_sale_end_time')
            ->whereIn('flash_sale_type', [1, 2])
            ->whereNotNull('flash_sale_value')
            ->where('flash_sale_start_time', '<=', $now)
            ->where('flash_sale_end_time', '>', $now)
            ->exists();

        if ($activeFlashSaleExists) {
            return back()
                ->withErrors(['flash_sale' => 'Đang có Flash Sale diễn ra. Vui lòng chờ chương trình kết thúc trước khi tạo mới.'])
                ->withInput();
        }

        $overlappingFlashSaleExists = Product::query()
            ->where('isFlashSale', true)
            ->whereNotNull('flash_sale_start_time')
            ->whereNotNull('flash_sale_end_time')
            ->whereIn('flash_sale_type', [1, 2])
            ->whereNotNull('flash_sale_value')
            ->where('flash_sale_start_time', '<', $endTime)
            ->where('flash_sale_end_time', '>', $startTime)
            ->exists();

        if ($overlappingFlashSaleExists) {
            return back()
                ->withErrors(['flash_sale' => 'Khung giờ đã chọn trùng với một Flash Sale khác.'])
                ->withInput();
        }

        $product->update([
            'isFlashSale' => true,
            'flash_sale_start_time' => $startTime,
            'flash_sale_end_time' => $endTime,
            'flash_sale_type' => $discountType,
            'flash_sale_value' => $discountValue,
        ]);

        return redirect()->route('admin.flash-sales.index')->with('success', 'Đã tạo Flash Sale thành công.');
    }
}
