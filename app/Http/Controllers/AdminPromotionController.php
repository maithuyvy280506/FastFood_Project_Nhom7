<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AdminPromotionController extends Controller
{
    // ==================== DANH SÁCH VOUCHER ====================
    public function index(Request $request): View
    {
        $this->ensureStaffOrAdmin();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,upcoming,expired,inactive,soldout'],
        ]);

        $now = now();
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';

        $promotions = Promotion::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                // Có dấu: giữ đúng dấu. Không dấu: tìm theo collation không dấu.
                $hasDiacritics = Str::ascii($search, 'vi') !== $search;
                $collation = $hasDiacritics ? 'utf8mb4_bin' : 'utf8mb4_unicode_ci';

                // Escape ký tự wildcard để %, _ và ! được tìm như văn bản.
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
                $pattern = '%'.$escaped.'%';

                $query->where(function (Builder $nested) use ($pattern, $collation): void {
                    $nested->whereRaw(
                        "LOWER(CONVERT(code USING utf8mb4)) COLLATE {$collation} LIKE LOWER(CONVERT(? USING utf8mb4)) COLLATE {$collation} ESCAPE '!'",
                        [$pattern]
                    )->orWhereRaw(
                        "LOWER(CONVERT(name USING utf8mb4)) COLLATE {$collation} LIKE LOWER(CONVERT(? USING utf8mb4)) COLLATE {$collation} ESCAPE '!'",
                        [$pattern]
                    );
                });
            })
            ->when($status === 'active', function (Builder $query) use ($now): void {
                $query->where('status', 1)
                    ->where('start_date', '<=', $now)
                    ->where('end_date', '>=', $now)
                    ->whereColumn('used', '<', 'quantity');
            })
            ->when($status === 'upcoming', function (Builder $query) use ($now): void {
                $query->where('status', 1)
                    ->where('start_date', '>', $now)
                    ->where('end_date', '>=', $now)
                    ->whereColumn('used', '<', 'quantity');
            })
            ->when($status === 'expired', function (Builder $query) use ($now): void {
                $query->where('status', 1)
                    ->where('end_date', '<', $now);
            })
            ->when($status === 'inactive', function (Builder $query): void {
                $query->where('status', 0);
            })
            ->when($status === 'soldout', function (Builder $query) use ($now): void {
                $query->where('status', 1)
                    ->where('end_date', '>=', $now)
                    ->whereColumn('used', '>=', 'quantity');
            })
            ->orderByDesc('id_promotion')
            ->paginate(15)
            ->withQueryString();

        return view('admin.promotions.index', compact(
            'promotions',
            'now'
        ));
    }

    // ==================== GIAO DIỆN THÊM VOUCHER ====================
    public function create(): View
    {
        $this->ensureAdmin();

        $nextCode = $this->nextCode();
        $promotion = null;

        return view('admin.promotions.create', compact(
            'nextCode',
            'promotion'
        ));
    }

    // ==================== LƯU VOUCHER MỚI ====================
    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate(
            $this->promotionRules(),
            $this->promotionMessages()
        );

        if ((int) $validated['type'] === 1
            && (int) $validated['value'] > 100) {
            return back()
                ->withErrors([
                    'value' => 'Mức giảm theo phần trăm không được vượt quá 100%.'
                ])
                ->withInput();
        }

        $promotion = DB::transaction(function () use ($validated): Promotion {
            $codes = Promotion::query()
                ->orderBy('id_promotion')
                ->lockForUpdate()
                ->pluck('code');

            return Promotion::query()->create(array_merge(
                [
                    'code' => $this->nextCode($codes),
                    'used' => 0,
                ],
                $this->promotionData($validated)
            ));
        });

        return redirect()->route('admin.promotions.index')
            ->with(
                'success',
                'Đã thêm mã khuyến mãi '.$promotion->code.'.'
            );
    }

    // ==================== GIAO DIỆN CHỈNH SỬA ====================
    public function edit(Promotion $promotion): View
    {
        $this->ensureAdmin();

        $nextCode = $promotion->code;

        return view('admin.promotions.edit', compact(
            'nextCode',
            'promotion'
        ));
    }

    // ==================== CẬP NHẬT VOUCHER ====================
    public function update(
        Request $request,
        Promotion $promotion
    ): RedirectResponse {
        $this->ensureAdmin();

        $validated = $request->validate(
            $this->promotionRules(),
            $this->promotionMessages()
        );

        if ((int) $validated['type'] === 1
            && (int) $validated['value'] > 100) {
            return back()
                ->withErrors([
                    'value' => 'Mức giảm theo phần trăm không được vượt quá 100%.'
                ])
                ->withInput();
        }

        return DB::transaction(function () use (
            $validated,
            $promotion
        ): RedirectResponse {
            $currentPromotion = Promotion::query()
                ->whereKey($promotion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Không cho giảm tổng số lượt xuống dưới số lượt đã dùng
            if ((int) $validated['quantity']
                < (int) $currentPromotion->used) {
                return back()
                    ->withErrors([
                        'quantity' => 'Tổng số lượng không được nhỏ hơn số mã đã sử dụng.'
                    ])
                    ->withInput();
            }

            $currentPromotion->update(
                $this->promotionData($validated)
            );

            return redirect()
                ->route('admin.promotions.index')
                ->with(
                    'success',
                    'Đã cập nhật mã khuyến mãi '.$currentPromotion->code.'.'
                );
        });
    }

    // ==================== KÍCH HOẠT / VÔ HIỆU HÓA ====================
// ==================== KÍCH HOẠT / VÔ HIỆU HÓA VOUCHER ====================
public function updateStatus(Request $request, Promotion $promotion): RedirectResponse
{
    $this->ensureAdmin();

    $validated = $request->validate([
        'status' => ['required', 'integer', 'in:0,1'],
    ], [
        'status.required' => 'Vui lòng chọn trạng thái khuyến mãi.',
        'status.integer' => 'Trạng thái không hợp lệ.',
        'status.in' => 'Trạng thái khuyến mãi không hợp lệ.',
    ]);

    $newStatus = (int) $validated['status'];

    return DB::transaction(function () use ($promotion, $newStatus): RedirectResponse {
        $currentPromotion = Promotion::query()
            ->whereKey($promotion->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        // Cập nhật trạng thái trực tiếp xuống MySQL
        $currentPromotion->status = $newStatus;
        $currentPromotion->saveOrFail();

        if ($newStatus === 0) {
            return back()->with(
                'success',
                'Đã vô hiệu hóa mã khuyến mãi '.$currentPromotion->code.'.'
            );
        }

        // Thông báo nếu voucher đã hết hạn
        if ($currentPromotion->end_date && $currentPromotion->end_date->lt(now())) {
            return back()->with(
                'success',
                'Đã kích hoạt mã '.$currentPromotion->code.'. Tuy nhiên, mã đã hết hạn. Vui lòng cập nhật thời hạn để tiếp tục sử dụng.'
            );
        }

        // Thông báo nếu voucher đã hết lượt
        if ((int) $currentPromotion->used >= (int) $currentPromotion->quantity) {
            return back()->with(
                'success',
                'Đã kích hoạt mã '.$currentPromotion->code.'. Tuy nhiên, mã đã hết lượt sử dụng. Vui lòng bổ sung số lượng.'
            );
        }

        return back()->with(
            'success',
            'Đã kích hoạt lại mã khuyến mãi '.$currentPromotion->code.'.'
        );
    });
}

// ==================== CHẶN XÓA VOUCHER ====================
public function destroy(Promotion $promotion): RedirectResponse
{
    $this->ensureAdmin();

    abort(403, 'Không được phép xóa mã khuyến mãi.');
}
        // ==================== KIỂM TRA QUYỀN ADMIN ====================
    private function ensureAdmin(): void
    {
        abort_unless(
            session()->has('user_id')
            && (int) session('user_role', -1) === 1,
            403,
            'Bạn không có quyền thực hiện chức năng này.'
        );
    }

    // ==================== KIỂM TRA QUYỀN XEM ====================
    private function ensureStaffOrAdmin(): void
    {
        abort_unless(
            session()->has('user_id')
            && in_array(
                (int) session('user_role', -1),
                [1, 2],
                true
            ),
            403,
            'Bạn không có quyền truy cập chức năng này.'
        );
    }

    // ==================== VALIDATION ====================
    private function promotionRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'integer', 'in:1,2,3'],
            'value' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'min_order_value' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'quantity' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', 'integer', 'in:0,1'],
        ];
    }

    // ==================== THÔNG BÁO VALIDATION ====================
    private function promotionMessages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên khuyến mãi.',
            'name.max' => 'Tên khuyến mãi không được vượt quá 255 ký tự.',
            'type.required' => 'Vui lòng chọn loại khuyến mãi.',
            'type.in' => 'Loại khuyến mãi không hợp lệ.',
            'value.required' => 'Vui lòng nhập giá trị khuyến mãi.',
            'value.integer' => 'Giá trị khuyến mãi phải là số nguyên.',
            'value.min' => 'Giá trị khuyến mãi không được nhỏ hơn 0.',
            'min_order_value.required' => 'Vui lòng nhập giá trị đơn hàng tối thiểu.',
            'min_order_value.integer' => 'Giá trị đơn hàng tối thiểu phải là số nguyên.',
            'min_order_value.min' => 'Giá trị đơn hàng tối thiểu không được nhỏ hơn 0.',
            'quantity.required' => 'Vui lòng nhập số lượng mã khuyến mãi.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng không được nhỏ hơn 0.',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
            'start_date.date_format' => 'Ngày bắt đầu không đúng định dạng.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc.',
            'end_date.date_format' => 'Ngày kết thúc không đúng định dạng.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
            'status.required' => 'Vui lòng chọn trạng thái.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ];
    }

    // ==================== CHUẨN HÓA DỮ LIỆU ====================
    private function promotionData(array $validated): array
    {
        return [
            'name' => trim($validated['name']),
            'type' => (int) $validated['type'],
            'value' => (int) $validated['value'],
            'min_order_value' => (int) $validated['min_order_value'],
            'quantity' => (int) $validated['quantity'],
            'start_date' => CarbonImmutable::createFromFormat(
                'Y-m-d',
                $validated['start_date']
            )->startOfDay(),
            'end_date' => CarbonImmutable::createFromFormat(
                'Y-m-d',
                $validated['end_date']
            )->endOfDay(),
            'status' => (int) $validated['status'],
        ];
    }

    // ==================== TỰ ĐỘNG SINH MÃ VOUCHER ====================
    private function nextCode(?Collection $codes = null): string
    {
        $codes ??= Promotion::query()->pluck('code');

        $largestNumber = $codes->reduce(
            function (int $largestNumber, string $code): int {
                if (preg_match('/^PROMO(\d+)$/i', $code, $matches) === 1) {
                    return max(
                        $largestNumber,
                        (int) $matches[1]
                    );
                }

                return $largestNumber;
            },
            0
        );

        return 'PROMO'.str_pad(
            (string) ($largestNumber + 1),
            3,
            '0',
            STR_PAD_LEFT
        );
    }
}