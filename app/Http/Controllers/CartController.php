<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Support\DashboardOrderChanges;
use App\Support\SePay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    private const SHIPPING_FEE = 30000;

    public function index(): View
    {
        $customer = User::query()->findOrFail((int) session('user_id'));

        $this->mergeExistingCartItems((int) $customer->id_user);

        return view('customer.cart.index', $this->cartPageData($customer));
    }

    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'food_id' => ['required', 'integer', 'exists:products,id_product'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'variants_selected' => ['sometimes', 'array'],
            'variants_selected.*' => ['string', 'max:255'],
            'variants' => ['sometimes', 'array'],
            'variants.*' => ['string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = Product::query()
            ->whereKey($validated['food_id'])
            ->where('is_active', 1)
            ->first();

        if (! $product) {
            return response()->json([
                'success' => false,
                'message' => 'Món ăn không còn được bán',
            ], 422);
        }

        $userId = (int) session('user_id');
        $quantity = (int) ($validated['quantity'] ?? 1);
        $variants = $validated['variants_selected'] ?? $validated['variants'] ?? [];
        $note = $validated['note'] ?? null;

        $merged = DB::transaction(function () use ($userId, $product, $quantity, $variants, $note): bool {
            // Khóa khách hàng để hai yêu cầu thêm món không tạo dòng trùng.
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $items = Cart::query()
                ->where('id_user', $userId)
                ->where('id_product', $product->id_product)
                ->orderBy('id_cart')
                ->lockForUpdate()
                ->get();
            $signature = $this->cartItemSignature($product->id_product, $variants, $note);
            $matches = $items->filter(fn (Cart $item): bool =>
                $this->cartItemSignature($item->id_product, $item->variants_selected, $item->note) === $signature
            )->values();

            if ($matches->isEmpty()) {
                Cart::create([
                    'id_user' => $userId,
                    'id_product' => $product->id_product,
                    'quantity' => $quantity,
                    'variants_selected' => $variants,
                    'note' => $note,
                ]);
                return false;
            }

            $newQuantity = (int) $matches->sum('quantity') + $quantity;
            if ($newQuantity > 99) {
                throw ValidationException::withMessages([
                    'quantity' => 'Số lượng của món cùng tùy chọn và ghi chú không được vượt quá 99.',
                ]);
            }
            $first = $matches->first();
            $first->update(['quantity' => $newQuantity]);
            foreach ($matches->slice(1) as $duplicate) {
                $duplicate->delete();
            }
            return true;
        });

        $totalCount = $this->totalCartQuantity((int) session('user_id'));

        return response()->json([
            'success' => true,
            'message' => $merged ? 'Đã tăng số lượng món trong giỏ hàng' : 'Đã thêm món vào giỏ hàng',
            'totalCount' => $totalCount,
            'cartCount' => $totalCount,
        ])->header('Cache-Control', 'no-store, private');
    }

    // So sánh đúng mã món, tập tùy chọn (không phụ thuộc thứ tự) và ghi chú.
    private function cartItemSignature($productId, $variants, $note): string
    {
        if (is_string($variants)) {
            $decoded = json_decode($variants, true);
            $variants = is_array($decoded) ? $decoded : [$variants];
        }
        if ($variants instanceof \Illuminate\Support\Collection) {
            $variants = $variants->all();
        }
        $variants = is_array($variants) ? $variants : [];
        // Giữ nguyên giá trị và số lần xuất hiện của từng tùy chọn.
        $keys = array_map(static fn ($value): string => serialize($value), $variants);
        sort($keys, SORT_STRING);

        return serialize([(int) $productId, $keys, (string) ($note ?? '')]);
    }

    private function mergeExistingCartItems(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $items = Cart::query()->where('id_user', $userId)
                ->orderBy('id_cart')->lockForUpdate()->get();
            $groups = $items->groupBy(fn (Cart $item): string =>
                $this->cartItemSignature($item->id_product, $item->variants_selected, $item->note)
            );
            foreach ($groups as $group) {
                $quantity = (int) $group->sum('quantity');
                // Không làm mất số lượng cũ nếu tổng đã vượt giới hạn 99.
                if ($group->count() < 2 || $quantity > 99) {
                    continue;
                }
                $group->first()->update(['quantity' => $quantity]);
                foreach ($group->slice(1) as $duplicate) {
                    $duplicate->delete();
                }
            }
        });
    }

    public function count(): JsonResponse
    {
        $totalCount = $this->totalCartQuantity((int) session('user_id'));

        return response()->json([
            'success' => true,
            'totalCount' => $totalCount,
            'cartCount' => $totalCount,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function totalCartQuantity(int $userId): int
    {
        return (int) Cart::query()
            ->where('id_user', $userId)
            ->sum('quantity');
    }

    public function update(Request $request, Cart $cart): JsonResponse|RedirectResponse
    {
        abort_unless($cart->id_user === (int) session('user_id'), 404);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $cart->update(['quantity' => $validated['quantity']]);

        if ($request->expectsJson()) {
            return response()->json(
                $this->cartJsonState(User::query()->findOrFail((int) session('user_id')), $cart)
            );
        }

        return back()->with('success', 'Đã cập nhật số lượng');
    }

    public function destroy(Request $request, Cart $cart): JsonResponse|RedirectResponse
    {
        abort_unless($cart->id_user === (int) session('user_id'), 404);

        $cart->delete();

        if ($request->expectsJson()) {
            return response()->json(
                $this->cartJsonState(User::query()->findOrFail((int) session('user_id')))
            );
        }

        return back()->with('success', 'Đã xóa món khỏi giỏ hàng');
    }

    public function clear(): RedirectResponse
    {
        Cart::query()
            ->where('id_user', (int) session('user_id'))
            ->delete();

        session()->forget('cart_promotion_id');

        return back()->with('success', 'Đã xóa tất cả món khỏi giỏ hàng');
    }

    public function applyPromotion(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'promotion_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $customer = User::query()->findOrFail((int) session('user_id'));

        if (empty($validated['promotion_id'])) {
            session()->forget('cart_promotion_id');

            if ($request->expectsJson()) {
                return response()->json($this->cartJsonState($customer));
            }

            return back()->with('success', 'Đã bỏ áp dụng voucher');
        }

        $cartItems = Cart::query()
            ->with('product')
            ->where('id_user', $customer->id_user)
            ->get();

        if ($cartItems->isEmpty()) {
            return $this->promotionFailure($request, 'Giỏ hàng đang trống');
        }

        $cartSubtotal = $cartItems->sum(
            fn (Cart $item): int => $item->product->currentPrice() * $item->quantity
        );
        $promotion = Promotion::query()->find((int) $validated['promotion_id']);

        if (! $promotion) {
            return $this->promotionFailure($request, 'Voucher không còn khả dụng');
        }

        if (! in_array($promotion->code, $customer->saved_vouchers ?? [], true)) {
            return $this->promotionFailure($request, 'Voucher chưa được lưu vào Kho Voucher');
        }

        if (Order::query()->where('id_user', $customer->id_user)->where('id_promotion', $promotion->id_promotion)->exists()) {
            return $this->promotionFailure($request, 'Bạn đã sử dụng voucher này trước đó');
        }

        if (! $promotion->isAvailable()) {
            return $this->promotionFailure($request, 'Voucher không còn khả dụng');
        }

        if ($cartSubtotal < $promotion->min_order_value) {
            return $this->promotionFailure($request, 'Đơn hàng chưa đạt giá trị tối thiểu của voucher');
        }

        session(['cart_promotion_id' => $promotion->id_promotion]);

        if ($request->expectsJson()) {
            return response()->json($this->cartJsonState($customer));
        }

        return back()->with('success', 'Đã áp dụng voucher '.$promotion->code);
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $cartItems = Cart::query()
            ->with('product')
            ->where('id_user', session('user_id'))
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng đang trống');
        }

        $subtotal = $cartItems->sum(
            fn (Cart $item): int => $item->product->currentPrice() * $item->quantity
        );
        $customer = User::query()->findOrFail((int) session('user_id'));
        $savedVoucherCodes = $customer->saved_vouchers ?? [];
        $availablePromotions = empty($savedVoucherCodes)
            ? collect()
            : Promotion::query()
                ->whereIn('code', $savedVoucherCodes)
                ->whereNotIn('id_promotion', Order::query()->where('id_user', $customer->id_user)->whereNotNull('id_promotion')->select('id_promotion'))
                ->orderBy('end_date')
                ->get()
                ->filter(fn (Promotion $promotion): bool => $promotion->isAvailable())
                ->values();

        $requestedPromotionId = (int) session('cart_promotion_id', 0);
        if (array_key_exists('promotion_id', $request->query())) {
            $request->validate(['promotion_id' => ['nullable', 'integer', 'min:1']]);
            $requestedPromotionId = (int) $request->query('promotion_id');
        }

        $selectedPromotion = $availablePromotions->firstWhere('id_promotion', $requestedPromotionId);
        if ($selectedPromotion && $subtotal < $selectedPromotion->min_order_value) {
            $selectedPromotion = null;
        }
        if ($selectedPromotion) {
            session(['cart_promotion_id' => $selectedPromotion->id_promotion]);
        } else {
            session()->forget('cart_promotion_id');
        }

        $shippingFee = self::SHIPPING_FEE;
        $discountAmount = $selectedPromotion
            ? $this->voucherDiscount($selectedPromotion, $subtotal, $shippingFee)
            : 0;
        $promotionError = match (true) {
            $requestedPromotionId === 0 => null,
            ! $selectedPromotion && $availablePromotions->contains('id_promotion', $requestedPromotionId) => 'Đơn hàng chưa đạt giá trị tối thiểu của voucher',
            ! $selectedPromotion => 'Voucher không còn khả dụng hoặc chưa được lưu vào Kho Voucher',
            default => null,
        };
        $bankTransferAvailable = SePay::isConfigured() && $subtotal + $shippingFee > $discountAmount;

        return view('customer.cart.checkout', compact(
            'cartItems',
            'customer',
            'subtotal',
            'availablePromotions',
            'selectedPromotion',
            'discountAmount',
            'promotionError',
            'shippingFee',
            'bankTransferAvailable',
        ));
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_address' => ['required', 'string', 'max:1000'],
            'method' => ['required', 'in:1,2'],
            'note' => ['nullable', 'string', 'max:1000'],
            'promotion_id' => ['nullable', 'integer', 'exists:promotions,id_promotion'],
        ]);
        $method = (int) $validated['method'];
        if ($method === Order::PAYMENT_BANK_TRANSFER && ! SePay::isConfigured()) {
            throw ValidationException::withMessages([
                'method' => 'Chuyển khoản qua VietQR hiện chưa khả dụng.',
            ]);
        }

        $cartItems = Cart::query()
            ->with('product')
            ->where('id_user', session('user_id'))
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng đang trống');
        }

        $shippingFee = self::SHIPPING_FEE;
        $unitPrices = [];

        foreach ($cartItems as $cartItem) {
            $unitPrices[$cartItem->id_cart] = $cartItem->product->currentPrice();
        }

        $subtotal = $cartItems->sum(
            fn (Cart $item): int => $unitPrices[$item->id_cart] * $item->quantity
        );
        $promotionId = array_key_exists('promotion_id', $validated)
            ? $validated['promotion_id']
            : session('cart_promotion_id');

        $order = DB::transaction(function () use (
            $validated,
            $method,
            $cartItems,
            $unitPrices,
            $subtotal,
            $shippingFee,
            $promotionId
        ): Order {
            $customer = User::query()->findOrFail((int) session('user_id'));
            $promotion = null;

            if (! empty($promotionId)) {
                $promotion = Promotion::query()
                    ->whereKey($promotionId)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $promotion
                    || ! in_array($promotion->code, $customer->saved_vouchers ?? [], true)
                    || Order::query()
                        ->where('id_user', $customer->id_user)
                        ->where('id_promotion', $promotion->id_promotion)
                        ->exists()
                    || ! $promotion->isAvailable()
                    || $subtotal < $promotion->min_order_value
                ) {
                    throw ValidationException::withMessages([
                        'promotion_id' => 'Voucher không hợp lệ, đã hết hạn hoặc đơn hàng chưa đạt giá trị tối thiểu',
                    ]);
                }
            }

            $discountAmount = $this->voucherDiscount($promotion, $subtotal, $shippingFee);
            $totalPrice = max(0, $subtotal + $shippingFee - $discountAmount);
            if ($method === Order::PAYMENT_BANK_TRANSFER && $totalPrice === 0) {
                throw ValidationException::withMessages([
                    'method' => 'Đơn hàng có tổng tiền 0đ. Vui lòng chọn thanh toán khi nhận hàng.',
                ]);
            }

            $order = Order::create([
                'id_user' => session('user_id'),
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'id_promotion' => $promotion?->id_promotion,
                'discount_amount' => $discountAmount,
                'total_price' => $totalPrice,
                'note' => $validated['note'] ?? null,
                'shipping_fee' => $shippingFee,
                'status' => $method === Order::PAYMENT_BANK_TRANSFER ? Order::STATUS_AWAITING_PAYMENT : Order::STATUS_PENDING,
                'method' => $method,
            ]);

            if ($order->isBankTransfer()) {
                $order->sepay_payment_code = $order->orderCode().'X'.strtoupper(bin2hex(random_bytes(4)));
                $order->saveOrFail();
            }

            foreach ($cartItems as $cartItem) {
                if (! $cartItem->product || ! $cartItem->product->is_active) {
                    throw new \RuntimeException('Một món trong giỏ không còn được bán');
                }

                $selectedVariants = $cartItem->variants_selected ?? [];

                if (is_string($selectedVariants)) {
                    $selectedVariants = json_decode($selectedVariants, true) ?? [$selectedVariants];
                }

                if (! is_array($selectedVariants)) {
                    $selectedVariants = [];
                }

                if ($cartItem->note) {
                    $selectedVariants[] = 'Ghi chú: '.$cartItem->note;
                }

                OrderDetail::create([
                    'id_order' => $order->id_order,
                    'id_product' => $cartItem->id_product,
                    'quantity' => $cartItem->quantity,
                    'variants_selected' => $selectedVariants,
                    'price' => $unitPrices[$cartItem->id_cart],
                ]);
            }

            if ($promotion) {
                $updatedPromotions = Promotion::query()
                    ->whereKey($promotion->getKey())
                    ->whereColumn('used', '<', 'quantity')
                    ->where('status', 1)
                    ->where('start_date', '<=', now())
                    ->where('end_date', '>=', now())
                    ->increment('used');

                if ($updatedPromotions !== 1) {
                    throw ValidationException::withMessages([
                        'promotion_id' => 'Voucher vừa hết lượt sử dụng, vui lòng chọn mã khác',
                    ]);
                }

                $customer->saved_vouchers = array_values(array_filter(
                    $customer->saved_vouchers ?? [],
                    static fn (string $code): bool => $code !== $promotion->code
                ));
                $customer->save();
            }

            Cart::query()
                ->where('id_user', session('user_id'))
                ->delete();

            return $order;
        });

        DashboardOrderChanges::publish();
        session()->forget('cart_promotion_id');

        $redirect = redirect()->route('customer.orders.show', $order);
        if ($order->isBankTransfer()) {
            return $redirect->withFragment('bankTransferPayment');
        }

        return $redirect->with('order_success', [
            'code' => $order->orderCode(),
            'total' => number_format($order->total_price, 0, ',', '.').'đ',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cartPageData(User $customer): array
    {
        $cartItems = Cart::query()
            ->with('product')
            ->where('id_user', $customer->id_user)
            ->get();
        $subtotal = $cartItems->sum(
            fn (Cart $item): int => $item->product->currentPrice() * $item->quantity
        );
        $savedVoucherCodes = $customer->saved_vouchers ?? [];
        $availablePromotions = empty($savedVoucherCodes)
            ? collect()
            : Promotion::query()
                ->whereIn('code', $savedVoucherCodes)
                ->whereNotIn('id_promotion', Order::query()->where('id_user', $customer->id_user)->whereNotNull('id_promotion')->select('id_promotion'))
                ->orderBy('end_date')
                ->get()
                ->filter(fn (Promotion $promotion): bool => $promotion->isAvailable())
                ->values();
        $selectedPromotionId = (int) session('cart_promotion_id', 0);
        $selectedPromotion = $selectedPromotionId === 0
            ? null
            : $availablePromotions->firstWhere('id_promotion', $selectedPromotionId);
        $promotionError = null;

        if ($selectedPromotionId !== 0 && ! $selectedPromotion) {
            session()->forget('cart_promotion_id');
            $promotionError = 'Voucher không còn khả dụng';
        } elseif ($selectedPromotion && $cartItems->isEmpty()) {
            session()->forget('cart_promotion_id');
            $selectedPromotion = null;
        } elseif ($selectedPromotion && $subtotal < $selectedPromotion->min_order_value) {
            $promotionError = 'Đơn hàng chưa đạt giá trị tối thiểu của voucher';
        }

        $shippingFee = self::SHIPPING_FEE;
        $discountAmount = $selectedPromotion && ! $promotionError
            ? $this->voucherDiscount($selectedPromotion, $subtotal, 0)
            : 0;

        return [
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'cartCount' => $cartItems->sum('quantity'),
            'availablePromotions' => $availablePromotions,
            'selectedPromotion' => $selectedPromotion,
            'promotionError' => $promotionError,
            'shippingFee' => $shippingFee,
            'discountAmount' => $discountAmount,
            'total' => max(0, $subtotal + $shippingFee - $discountAmount),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cartJsonState(User $customer, ?Cart $cartItem = null): array
    {
        $cartData = $this->cartPageData($customer);
        $cartItem?->loadMissing('product');

        return [
            'success' => true,
            'cartCount' => (int) $cartData['cartCount'],
            'totalCount' => (int) $cartData['cartCount'],
            'subtotal' => $cartData['subtotal'],
            'discountAmount' => $cartData['discountAmount'],
            'shippingFee' => $cartData['shippingFee'],
            'total' => $cartData['total'],
            'selectedPromotionId' => $cartData['selectedPromotion']?->id_promotion,
            'selectedPromotionCode' => $cartData['selectedPromotion']?->code,
            'shippingVoucherPending' => $cartData['selectedPromotion'] !== null
                && ! $cartData['promotionError']
                && (int) $cartData['selectedPromotion']->type === Promotion::TYPE_SHIPPING,
            'promotionError' => $cartData['promotionError'],
            'isEmpty' => $cartData['cartItems']->isEmpty(),
            'quantity' => $cartItem?->quantity,
            'itemSubtotal' => $cartItem
                ? $cartItem->product->currentPrice() * $cartItem->quantity
                : null,
        ];
    }

    // Voucher ship chỉ giảm phí giao hàng; voucher món chỉ giảm tiền món.
    private function voucherDiscount(?Promotion $promotion, int $subtotal, int $shippingFee): int
    {
        if (! $promotion) {
            return 0;
        }

        if ((int) $promotion->type === Promotion::TYPE_SHIPPING) {
            return max(0, min($shippingFee, (int) $promotion->discountAmount($subtotal, $shippingFee)));
        }

        return max(0, min($subtotal, (int) $promotion->discountAmount($subtotal, 0)));
    }

    private function promotionFailure(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 422);
        }

        return back()->with('error', $message);
    }
}
