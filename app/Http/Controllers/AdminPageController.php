<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Support\DashboardOrderChanges;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPageController extends Controller
{
    private const ORDER_STATUS_OPTIONS = [
        Order::STATUS_PENDING => 'Chờ xác nhận',
        Order::STATUS_PREPARING => 'Đang chuẩn bị',
        Order::STATUS_DELIVERING => 'Đang giao',
        Order::STATUS_DELIVERED => 'Đã giao',
        Order::STATUS_CANCELLED => 'Đã hủy',
    ];

    private const ORDER_STATUS_CLASSES = [
        Order::STATUS_PENDING => 'status-pending',
        Order::STATUS_PREPARING => 'status-preparing',
        Order::STATUS_DELIVERING => 'status-delivering',
        Order::STATUS_DELIVERED => 'status-delivered',
        Order::STATUS_CANCELLED => 'status-cancelled',
    ];

    private const ORDER_STATUS_FILTERS = [
        0 => Order::STATUS_PENDING,
        4 => Order::STATUS_PREPARING,
        5 => Order::STATUS_DELIVERING,
        1 => Order::STATUS_DELIVERED,
        2 => Order::STATUS_CANCELLED,
    ];

    private const FINAL_ORDER_STATUSES = [
        Order::STATUS_DELIVERED,
        Order::STATUS_CANCELLED,
    ];

    public function dashboard(Request $request): View
    {
        $to = CarbonImmutable::today();
        $from = $to->subDays(6);

        $stats = $this->getDashboardStats($from, $to->endOfDay());

        return view('admin.dashboard', [
            'pendingOrders' => $stats['pendingOrders'],
            'topCustomers' => $stats['topCustomers'],
            'topFoods' => $stats['topFoods'],
            'stats' => $stats,
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
        ]);
    }

    public function dashboardStats(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $from = CarbonImmutable::parse($validated['from'])->startOfDay();
        $to = CarbonImmutable::parse($validated['to'])->endOfDay();

        if ($from->diffInDays($to) > 365) {
            return response()->json([
                'success' => false,
                'message' => 'Khoảng thời gian lọc tối đa là 365 ngày',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'stats' => $this->getDashboardStats($from, $to),
        ]);
    }

    /**
     * @return array{
     *   revenue: int,
     *   pending: int,
     *   total: int,
     *   delivered: int,
     *   cancelled: int,
     *   cancellationRate: float,
     *   daily: array<int, array{label: string, date: string, count: int}>,
     *   topCustomers: array<int, array{name: string, orders: int, spent: string}>,
     *   topFoods: array<int, array{name: string, quantity: int}>,
     *   pendingOrders: array<int, array{id: int, code: string, createdAt: string}>
     * }
     */
    private function getDashboardStats(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $baseQuery = Order::query()
            ->whereBetween('created_at', [$from, $to]);

        $revenue = (int) (clone $baseQuery)
            ->where('status', Order::STATUS_DELIVERED)
            ->sum('total_price');
        $pending = (clone $baseQuery)->where('status', Order::STATUS_PENDING)->count();
        $total = (clone $baseQuery)->count();
        $delivered = (clone $baseQuery)->where('status', Order::STATUS_DELIVERED)->count();
        $cancelled = (clone $baseQuery)->where('status', Order::STATUS_CANCELLED)->count();
        $cancellationRate = $total > 0 ? round(($cancelled * 100) / $total, 1) : 0.0;

        $groupedCounts = (clone $baseQuery)
            ->selectRaw('DATE(created_at) as order_date, COUNT(*) as order_count')
            ->groupByRaw('DATE(created_at)')
            ->pluck('order_count', 'order_date')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $daily = [];
        $cursor = $from->startOfDay();
        $lastDay = $to->startOfDay();
        while ($cursor->lte($lastDay)) {
            $date = $cursor->toDateString();
            $daily[] = [
                'label' => $cursor->format('d/m'),
                'date' => $date,
                'count' => $groupedCounts[$date] ?? 0,
            ];
            $cursor = $cursor->addDay();
        }

        $topCustomers = (clone $baseQuery)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw('customer_name, COUNT(*) as order_count, SUM(total_price) as total_spent')
            ->groupBy('customer_name')
            ->orderByDesc('total_spent')
            ->limit(3)
            ->get()
            ->map(fn ($row): array => [
                'name' => $row->customer_name,
                'orders' => (int) $row->order_count,
                'spent' => number_format((int) $row->total_spent, 0, ',', '.').' đ',
            ])
            ->all();

        $topFoods = DB::table('order_details')
            ->join('orders', 'orders.id_order', '=', 'order_details.id_order')
            ->join('products', 'products.id_product', '=', 'order_details.id_product')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw('products.name, SUM(order_details.quantity) as total_quantity')
            ->groupBy('products.id_product', 'products.name')
            ->orderByDesc('total_quantity')
            ->limit(3)
            ->get()
            ->map(fn ($row): array => [
                'name' => $row->name,
                'quantity' => (int) $row->total_quantity,
            ])
            ->all();

        $pendingOrders = Order::query()
            ->where('status', Order::STATUS_PENDING)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id_order,
                'code' => 'DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT),
                'createdAt' => $order->created_at?->format('d/m H:i') ?? '',
            ])
            ->all();

        return [
            'revenue' => $revenue,
            'pending' => $pending,
            'total' => $total,
            'delivered' => $delivered,
            'cancelled' => $cancelled,
            'cancellationRate' => $cancellationRate,
            'daily' => $daily,
            'topCustomers' => $topCustomers,
            'topFoods' => $topFoods,
            'pendingOrders' => $pendingOrders,
        ];
    }

    public function orders(Request $request): View
    {
        $status = $request->query('status');
        abort_if(
            $status !== null
                && (! is_string($status) || ! ctype_digit($status) || ! array_key_exists((int) $status, self::ORDER_STATUS_FILTERS)),
            400,
            'Trạng thái đơn hàng không hợp lệ.'
        );

        $sort = $request->query('sort', 'newest');
        abort_unless(
            is_string($sort) && in_array($sort, ['newest', 'highest'], true),
            400,
            'Kiểu sắp xếp đơn hàng không hợp lệ.'
        );

        $ordersQuery = Order::query()->with('user');

        if ($status !== null) {
            $ordersQuery->where('status', self::ORDER_STATUS_FILTERS[(int) $status]);
        }

        if ($sort === 'highest') {
            $ordersQuery->orderByDesc('total_price');
        } else {
            $ordersQuery->latest('created_at');
        }

        $orders = $ordersQuery
            ->orderByDesc('id_order')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Order $order) {
                $legacyValues = [
                    'id' => $order->id_order,
                    'code' => 'DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT),
                    'date' => $order->created_at?->format('d/m/Y H:i') ?? '',
                    'customer' => $order->customer_name,
                    'payment' => $order->method === 2 ? 'Chuyển khoản' : 'Tiền mặt',
                    'updated' => $order->updated_at?->format('d/m/Y H:i') ?? '',
                    'total' => number_format($order->total_price, 0, ',', '.').' đ',
                    'status' => $order->statusLabel(),
                    'statusCode' => $order->status,
                ];

                return new class($order, $legacyValues, self::ORDER_STATUS_CLASSES) implements \ArrayAccess
                {
                    public function __construct(
                        private Order $order,
                        private array $legacyValues,
                        private array $statusClasses
                    ) {}

                    public function __get(string $name): mixed
                    {
                        return match ($name) {
                            'statusLabel' => $this->order->statusLabel(),
                            'statusClass' => $this->statusClasses[$this->order->status] ?? 'status-unknown',
                            'paymentStatusLabel' => $this->order->paymentStatusLabel(),
                            default => $this->order->{$name},
                        };
                    }

                    public function offsetExists(mixed $offset): bool
                    {
                        return array_key_exists($offset, $this->legacyValues);
                    }

                    public function offsetGet(mixed $offset): mixed
                    {
                        return $this->legacyValues[$offset] ?? null;
                    }

                    public function offsetSet(mixed $offset, mixed $value): void
                    {
                        throw new \LogicException('Admin order rows are read-only.');
                    }

                    public function offsetUnset(mixed $offset): void
                    {
                        throw new \LogicException('Admin order rows are read-only.');
                    }
                };
            });

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderStatuses' => self::ORDER_STATUS_OPTIONS,
            'orderStatusLabels' => self::ORDER_STATUS_OPTIONS,
            'orderStatusClasses' => self::ORDER_STATUS_CLASSES,
            'finalOrderStatuses' => self::FINAL_ORDER_STATUSES,
            'activeStatus' => $status,
            'sort' => $sort,
        ]);
    }

    public function showOrder(int $id): View
    {
        $order = Order::query()
            ->with(['details.product', 'user'])
            ->findOrFail($id);

        $items = $order->details->map(function (OrderDetail $detail): OrderDetail {
            $detail->setAttribute('name', $detail->product->name);
            $detail->setAttribute('image', $detail->product->image);
            $detail->setAttribute('unitPrice', number_format($detail->price, 0, ',', '.').' đ');
            $detail->setAttribute('total', number_format($detail->price * $detail->quantity, 0, ',', '.').' đ');

            return $detail;
        });
        $itemTotal = $order->details->sum(
            fn ($detail): int => (int) $detail->price * (int) $detail->quantity
        );

        return view('admin.orders.show', [
            'order' => $order,
            'orderCode' => 'DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT),
            'items' => $items,
            'itemTotal' => $itemTotal,
            'statusLabel' => $order->statusLabel(),
            'statusClass' => self::ORDER_STATUS_CLASSES[$order->status] ?? 'status-unknown',
        ]);
    }

    public function confirmPayment(Request $request, Order $order): RedirectResponse
    {
        $userId = $request->session()->get('user_id');
        abort_unless($userId, 403);

        $confirmed = Order::query()->whereKey($order->getKey())
            ->where('method', Order::PAYMENT_BANK_TRANSFER)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereNull('paid_at')
            ->update([
                'paid_at' => now(),
                'payment_confirmed_by' => $userId,
            ]);

        if ($confirmed) {
            DashboardOrderChanges::publish();
        }

        $redirect = redirect()->route('admin.orders.show', $order->getKey());
        if ($confirmed || ($order->refresh()->isBankTransfer() && $order->isPaid())) {
            return $redirect->with('success', 'Đã xác nhận nhận thanh toán.');
        }

        return $redirect->with('error', 'Đơn hàng này không thể xác nhận thanh toán chuyển khoản.');
    }

    public function updateOrderStatus(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'integer', 'in:0,1,2,3,4'],
        ]);

        $newStatus = (int) $validated['status'];
        $updated = Order::query()
            ->whereKey($order->getKey())
            ->whereNotIn('status', self::FINAL_ORDER_STATUSES)
            ->update([
                'status' => $newStatus,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            $order->refresh();

            if (in_array($order->status, self::FINAL_ORDER_STATUSES, true)) {
                return $this->statusUpdateFailure(
                    $request,
                    'Đơn đã giao hoặc đã hủy, không thể thay đổi trạng thái.'
                );
            }

            if ($order->status !== $newStatus) {
                abort(409, 'Đơn hàng vừa được cập nhật. Vui lòng tải lại trang.');
            }
        }

        $order->refresh();

        if ($updated > 0) {
            DashboardOrderChanges::publish();
        }

        if (! $request->expectsJson()) {
            return redirect()
                ->route('admin.orders.index')
                ->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
        }

        return response()->json([
            'success' => true,
            'status' => $order->status,
            'statusLabel' => $order->statusLabel(),
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->updateOrderStatus($request, Order::query()->findOrFail($id));
    }

    public function customers(Request $request): View
    {
        $status = $request->query('status');
        abort_if(
            $status !== null && (! is_string($status) || ! in_array($status, ['active', 'inactive'], true)),
            400,
            'Trạng thái khách hàng không hợp lệ.'
        );

        $customersQuery = User::query()
            ->where('role', 0)
            ->orderBy('id_user');

        if ($status === 'active') {
            $customersQuery->where('status', 1);
        } elseif ($status === 'inactive') {
            $customersQuery->where('status', 0);
        }

        $customers = $customersQuery
            ->paginate(10)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'activeStatus' => $status,
        ]);
    }

    public function toggleCustomerStatus(int $id): RedirectResponse
    {
        $customer = User::query()
            ->where('role', 0)
            ->findOrFail($id);

        $customer->status = $customer->status === 1 ? 0 : 1;
        $customer->save();

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'Cập nhật trạng thái khách hàng thành công!');
    }

    private function statusUpdateFailure(Request $request, string $message): JsonResponse|RedirectResponse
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
