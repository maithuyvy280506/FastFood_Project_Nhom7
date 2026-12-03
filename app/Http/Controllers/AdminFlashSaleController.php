<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminFlashSaleController extends Controller
{
    // ==================== TRANG QUẢN LÝ FLASH SALE ====================

    public function index(): View
    {
        $now = CarbonImmutable::now('Asia/Ho_Chi_Minh');

        // Lấy tất cả món ăn còn hàng
        $availableProducts = Product::query()
            ->leftJoin(
                'categories',
                'categories.id_category',
                '=',
                'products.id_category'
            )
            ->where('products.is_active', true)
            ->select(
                'products.*',
                'categories.name as category_name'
            )
            ->orderBy('categories.name')
            ->orderBy('products.name')
            ->get();

        // Lấy danh sách Flash Sale
        $flashSales = Product::query()
            ->leftJoin(
                'categories',
                'categories.id_category',
                '=',
                'products.id_category'
            )
            ->where(function ($query) {
                $query->where('products.isFlashSale', true)
                    ->orWhere(function ($query) {
                        $query
                            ->whereNotNull('products.flash_sale_start_time')
                            ->whereNotNull('products.flash_sale_end_time');
                    });
            })
            ->select(
                'products.*',
                'categories.name as category_name'
            )
            ->orderByDesc('products.flash_sale_start_time')
            ->get();

        // Flash Sale đang diễn ra
        $activeFlashSales = $flashSales
            ->filter(fn (Product $product) => $product->isFlashSaleActive()
            )
            ->values();

        // Flash Sale sắp diễn ra
        $upcomingFlashSales = $flashSales
            ->filter(fn (Product $product) => $product->isFlashSaleUpcoming()
            )
            ->values();

        // Flash Sale đã kết thúc
        $expiredFlashSales = $flashSales
            ->filter(fn (Product $product) => $product->isFlashSaleExpired()
            )
            ->values();

        // Các món có thể chọn
        $selectableProducts = $availableProducts
            ->filter(fn (Product $product) => ! $product->hasPendingFlashSale()
            )
            ->values();

        // Thời gian mặc định
        $defaultStartTime = $now
            ->addMinutes(5)
            ->format('Y-m-d\TH:i');

        $defaultEndTime = $now
            ->addMinutes(65)
            ->format('Y-m-d\TH:i');

        // Giữ tương thích với biến cũ nếu layout cần sử dụng
        $activeFlashSale = $activeFlashSales->first();

        return view('admin.flash-sales.index', compact(
            'availableProducts',
            'selectableProducts',
            'flashSales',
            'activeFlashSales',
            'upcomingFlashSales',
            'expiredFlashSales',
            'activeFlashSale',
            'defaultStartTime',
            'defaultEndTime'
        ));
    }

    // ==================== TẠO FLASH SALE NHIỀU MÓN ====================

    public function store(Request $request): RedirectResponse
    {
        // Kiểm tra dữ liệu
        $validated = $request->validate([
            'product_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'product_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id_product')
                    ->where('is_active', true),
            ],

            'flash_sale_type' => [
                'required',
                'integer',
                'in:1,2',
            ],

            'flash_sale_value' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],

            'flash_sale_start_time' => [
                'required',
                'date_format:Y-m-d\TH:i',
            ],

            'flash_sale_end_time' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'after:flash_sale_start_time',
            ],

        ], [
            'product_ids.required' => 'Vui lòng chọn ít nhất một món ăn.',

            'product_ids.array' => 'Danh sách món ăn không hợp lệ.',

            'product_ids.min' => 'Vui lòng chọn ít nhất một món ăn.',

            'product_ids.*.exists' => 'Có món ăn không tồn tại hoặc đã hết hàng.',

            'product_ids.*.distinct' => 'Danh sách món ăn bị trùng.',

            'product_ids.*.integer' => 'Mã món ăn không hợp lệ.',

            'flash_sale_type.required' => 'Vui lòng chọn hình thức giảm giá.',

            'flash_sale_type.in' => 'Hình thức giảm giá không hợp lệ.',

            'flash_sale_value.required' => 'Vui lòng nhập mức giảm.',

            'flash_sale_value.integer' => 'Mức giảm phải là số nguyên.',

            'flash_sale_value.min' => 'Mức giảm phải lớn hơn 0.',

            'flash_sale_value.max' => 'Mức giảm vượt quá giá trị cho phép.',

            'flash_sale_start_time.required' => 'Vui lòng chọn thời gian bắt đầu.',

            'flash_sale_start_time.date_format' => 'Thời gian bắt đầu không hợp lệ.',

            'flash_sale_end_time.required' => 'Vui lòng chọn thời gian kết thúc.',

            'flash_sale_end_time.date_format' => 'Thời gian kết thúc không hợp lệ.',

            'flash_sale_end_time.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
        ]);

        $productIds = collect($validated['product_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $discountType = (int) $validated['flash_sale_type'];
        $discountValue = (int) $validated['flash_sale_value'];

        // ==================== KIỂM TRA MỨC GIẢM ====================

        if ($discountType === 1 && $discountValue > 100) {
            return back()
                ->withErrors([
                    'flash_sale_value' => 'Mức giảm theo phần trăm không được vượt quá 100%.',
                ])
                ->withInput();
        }

        // ==================== XỬ LÝ THỜI GIAN ====================

        $timezone = 'Asia/Ho_Chi_Minh';

        $now = CarbonImmutable::now($timezone);

        $startTime = CarbonImmutable::createFromFormat(
            'Y-m-d\TH:i',
            $validated['flash_sale_start_time'],
            $timezone
        )->startOfMinute();

        $endTime = CarbonImmutable::createFromFormat(
            'Y-m-d\TH:i',
            $validated['flash_sale_end_time'],
            $timezone
        )->startOfMinute();

        if ($startTime->lt($now->startOfMinute())) {
            return back()
                ->withErrors([
                    'flash_sale_start_time' => 'Thời gian bắt đầu không được ở trong quá khứ.',
                ])
                ->withInput();
        }

        if ($endTime->lte($startTime)) {
            return back()
                ->withErrors([
                    'flash_sale_end_time' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
                ])
                ->withInput();
        }

        if ($endTime->lte($now)) {
            return back()
                ->withErrors([
                    'flash_sale_end_time' => 'Thời gian kết thúc phải lớn hơn thời gian hiện tại.',
                ])
                ->withInput();
        }

        // ==================== LƯU FLASH SALE ====================

        $totalProducts = DB::transaction(function () use (
            $productIds,
            $discountType,
            $discountValue,
            $startTime,
            $endTime
        ) {
            // Khóa các món được chọn trong lúc cập nhật
            $products = Product::query()
                ->whereIn('id_product', $productIds)
                ->orderBy('id_product')
                ->lockForUpdate()
                ->get();

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'product_ids' => 'Một số món ăn không còn tồn tại.',
                ]);
            }

            // Kiểm tra lại thời gian sau khi lấy khóa
            if ($endTime->lte(now())) {
                throw ValidationException::withMessages([
                    'flash_sale_end_time' => 'Chương trình đã hết hạn. Vui lòng chọn lại thời gian.',
                ]);
            }

            // Kiểm tra từng món trước khi lưu
            foreach ($products as $product) {

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'product_ids' => 'Món "'.$product->name.'" đang hết hàng.',
                    ]);
                }

                // Chỉ kiểm tra lịch của chính món được chọn
                if ($product->hasPendingFlashSale()) {
                    throw ValidationException::withMessages([
                        'product_ids' => 'Món "'.$product->name.'" đã có Flash Sale đang diễn ra hoặc đã được lên lịch.',
                    ]);
                }

                // Giảm tiền không được vượt quá giá món
                if (
                    $discountType === 2
                    && $discountValue > $product->price
                ) {
                    throw ValidationException::withMessages([
                        'flash_sale_value' => 'Mức giảm không được lớn hơn giá món "'
                            .$product->name
                            .'" ('
                            .number_format(
                                $product->price,
                                0,
                                ',',
                                '.'
                            )
                            .'đ).',
                    ]);
                }
            }

            // Cập nhật tất cả món cùng mức giảm
            foreach ($products as $product) {
                $product->update([
                    'isFlashSale' => true,
                    'flash_sale_start_time' => $startTime,
                    'flash_sale_end_time' => $endTime,
                    'flash_sale_type' => $discountType,
                    'flash_sale_value' => $discountValue,
                ]);
            }

            return $products->count();
        });

        // ==================== THÔNG BÁO ====================

        $discountText = $discountType === 1
            ? $discountValue.'%'
            : number_format($discountValue, 0, ',', '.').'đ';

        $message = 'Đã tạo Flash Sale cho '
            .$totalProducts
            .' món ăn với mức giảm '
            .$discountText
            .' thành công.';

        return redirect()
            ->route('admin.flash-sales.index')
            ->with('success', $message);
    }
}
