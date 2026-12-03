<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminPromotionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,upcoming,expired'],
        ]);
        $now = now();

        $promotions = Promotion::query()
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%');
                });
            })
            ->when(($filters['status'] ?? null) === 'active', function (Builder $query) use ($now): void {
                $query->where('status', 1)
                    ->where('start_date', '<=', $now)
                    ->where('end_date', '>=', $now);
            })
            ->when(($filters['status'] ?? null) === 'upcoming', function (Builder $query) use ($now): void {
                $query->where('status', 1)->where('start_date', '>', $now);
            })
            ->when(($filters['status'] ?? null) === 'expired', function (Builder $query) use ($now): void {
                $query->where(function (Builder $query) use ($now): void {
                    $query->where('status', 0)->orWhere('end_date', '<', $now);
                });
            })
            ->orderByDesc('id_promotion')
            ->paginate(15)
            ->withQueryString();

        return view('admin.promotions.index', compact('promotions'));
    }

    public function create(): View
    {
        $nextCode = $this->nextCode();
        $promotion = null;

        return view('admin.promotions.create', compact('nextCode', 'promotion'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->promotionRules());

        if ((int) $validated['type'] === 1 && (int) $validated['value'] > 100) {
            return back()
                ->withErrors(['value' => 'Mức giảm theo phần trăm không được vượt quá 100%.'])
                ->withInput();
        }

        $promotion = DB::transaction(function () use ($validated): Promotion {
            $codes = Promotion::query()
                ->orderBy('id_promotion')
                ->lockForUpdate()
                ->pluck('code');

            return Promotion::query()->create(array_merge(
                ['code' => $this->nextCode($codes)],
                $this->promotionData($validated),
            ));
        });

        return redirect()->route('admin.promotions.index')
            ->with('success', 'Đã thêm mã khuyến mãi '.$promotion->code.'.');
    }

    public function edit(Promotion $promotion): View
    {
        $nextCode = $promotion->code;

        return view('admin.promotions.edit', compact('nextCode', 'promotion'));
    }

    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $validated = $request->validate($this->promotionRules());

        if ((int) $validated['type'] === 1 && (int) $validated['value'] > 100) {
            return back()
                ->withErrors(['value' => 'Mức giảm theo phần trăm không được vượt quá 100%.'])
                ->withInput();
        }

        if ((int) $validated['quantity'] < $promotion->used) {
            return back()
                ->withErrors(['quantity' => 'Tổng số lượng không được nhỏ hơn số mã đã sử dụng.'])
                ->withInput();
        }

        $promotion->update($this->promotionData($validated));

        return redirect()->route('admin.promotions.index')
            ->with('success', 'Đã cập nhật mã khuyến mãi '.$promotion->code.'.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $code = $promotion->code;
        $promotion->delete();

        return redirect()->route('admin.promotions.index')
            ->with('success', 'Đã xóa mã khuyến mãi '.$code.'.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function promotionRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'integer', 'in:1,2,3'],
            'value' => ['required', 'integer', 'min:0'],
            'min_order_value' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', 'in:0,1'],
        ];
    }

    /**
     * @param  array<string, int|string>  $validated
     * @return array<string, int|CarbonImmutable>
     */
    private function promotionData(array $validated): array
    {
        return [
            'name' => $validated['name'],
            'type' => (int) $validated['type'],
            'value' => (int) $validated['value'],
            'min_order_value' => (int) $validated['min_order_value'],
            'quantity' => (int) $validated['quantity'],
            'start_date' => CarbonImmutable::createFromFormat('Y-m-d', $validated['start_date'])->startOfDay(),
            'end_date' => CarbonImmutable::createFromFormat('Y-m-d', $validated['end_date'])->endOfDay(),
            'status' => (int) $validated['status'],
        ];
    }

    /**
     * @param  Collection<int, string>|null  $codes
     */
    private function nextCode(?Collection $codes = null): string
    {
        $codes ??= Promotion::query()->pluck('code');

        $largestNumber = $codes->reduce(function (int $largestNumber, string $code): int {
            if (preg_match('/^PROMO(\d+)$/i', $code, $matches) === 1) {
                return max($largestNumber, (int) $matches[1]);
            }

            return $largestNumber;
        }, 0);

        return 'PROMO'.str_pad((string) ($largestNumber + 1), 3, '0', STR_PAD_LEFT);
    }
}
