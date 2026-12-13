<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Support\DashboardOrderChanges;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminPageController extends Controller
{
    private const ORDER_STATUS_OPTIONS = [
        Order::STATUS_PENDING => 'Chờ xác nhận',
        Order::STATUS_PREPARING => 'Đang chuẩn bị',
        Order::STATUS_DELIVERING => 'Đang giao',
        Order::STATUS_DELIVERED => 'Đã nhận món',
        Order::STATUS_AWAITING_RECEIPT => 'Đã giao',
        Order::STATUS_CANCELLED => 'Đã hủy',
    ];

    private const ORDER_STATUS_CLASSES = [
        Order::STATUS_PENDING => 'status-pending',
        Order::STATUS_PREPARING => 'status-preparing',
        Order::STATUS_DELIVERING => 'status-delivering',
        Order::STATUS_DELIVERED => 'status-delivered',
        Order::STATUS_AWAITING_RECEIPT => 'status-delivering',
        Order::STATUS_CANCELLED => 'status-cancelled',
        Order::STATUS_AWAITING_PAYMENT => 'status-pending',
    ];

    // Bộ lọc tổng hợp, không phải trạng thái lưu trong DB.
    private const FILTER_PENDING_REFUND = 7;

    private const ORDER_STATUS_FILTERS = [
        0 => Order::STATUS_PENDING,
        4 => Order::STATUS_PREPARING,
        5 => Order::STATUS_DELIVERING,
        1 => Order::STATUS_DELIVERED,
        2 => Order::STATUS_CANCELLED,
        3 => Order::STATUS_AWAITING_PAYMENT,
        6 => Order::STATUS_AWAITING_RECEIPT,
    ];

    private const FINAL_ORDER_STATUSES = [
        Order::STATUS_DELIVERED,
        Order::STATUS_CANCELLED,
    ];

    public function dashboard(Request $request): View
    {
        $today = CarbonImmutable::today();
        $from = $today->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        $to = $from->addDays(6);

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

        if ($request->boolean('report')) {
            abort_unless((int) $request->session()->get('user_role') === 1
                && $request->session()->has('user_id'), 403);

            return response()->json([
                'success' => true,
                'report' => $this->getDetailedRevenueReport($from, $to, $request),
            ])->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'success' => true,
            'stats' => $this->getDashboardStats($from, $to),
        ]);
    }

    private function revenueTimeSql(): string
    {
        return 'CASE WHEN orders.method = '.(int) Order::PAYMENT_BANK_TRANSFER
            .' THEN GREATEST(orders.updated_at, orders.paid_at) ELSE orders.paid_at END';
    }

    // Doanh thu: đơn đã nhận món và đã thanh toán.
    private function getDetailedRevenueReport(CarbonImmutable $from, CarbonImmutable $to, Request $request): array
    {
        $time = $this->revenueTimeSql();
        $orders = Order::query()
            ->where('status', Order::STATUS_DELIVERED)
            ->whereNotNull('paid_at')
            ->whereRaw("({$time}) BETWEEN ? AND ?", [$from, $to])
            ->orderByRaw($time)
            ->orderBy('id_order')
            ->select(['id_order', 'customer_name', 'method', 'total_price'])
            ->selectRaw("{$time} as revenue_at")
            ->get();

        $daily = [];
        $details = [];
        foreach ($orders as $order) {
            $date = CarbonImmutable::parse($order->revenue_at)->format('Y-m-d');
            $amount = (int) $order->total_price;
            $daily[$date] ??= ['date' => $date, 'count' => 0, 'revenue' => 0];
            $daily[$date]['count']++;
            $daily[$date]['revenue'] += $amount;
            $details[] = [
                'code' => '#DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT),
                'customer' => $order->customer_name,
                'createdAt' => CarbonImmutable::parse($order->revenue_at)->format('d/m/Y H:i'),
                'payment' => (int) $order->method === Order::PAYMENT_BANK_TRANSFER ? 'Chuyển khoản QR' : 'COD',
                'revenue' => $amount,
            ];
        }

        return [
            'from' => $from->format('d/m/Y'),
            'to' => $to->format('d/m/Y'),
            'issuedAt' => now('Asia/Ho_Chi_Minh')->format('d/m/Y'),
            'preparedBy' => User::query()->where('id_user', $request->session()->get('user_id'))->value('name') ?? '',
            'count' => count($details),
            'revenue' => array_sum(array_column($details, 'revenue')),
            'daily' => array_values($daily),
            'orders' => $details,
        ];
    }

    // Biểu đồ và bảng tuần độc lập với khoảng ngày lọc báo cáo.
    private function getCalendarWeekStats(): array
    {
        $weekStart = CarbonImmutable::today()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $historyStart = $weekStart->subWeeks(3);
        $time = $this->revenueTimeSql();
        $grouped = Order::query()
            ->where('status', Order::STATUS_DELIVERED)
            ->whereNotNull('paid_at')
            ->whereRaw("({$time}) BETWEEN ? AND ?", [$historyStart, $weekEnd->endOfDay()])
            ->selectRaw("DATE({$time}) as order_date, COUNT(*) as order_count, SUM(total_price) as revenue")
            ->groupByRaw("DATE({$time})")
            ->get()->keyBy('order_date');

        $daily = [];
        $weekly = [];
        $labels = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
        for ($week = $historyStart; $week->lte($weekStart); $week = $week->addWeek()) {
            $summary = [
                'from' => $week->toDateString(),
                'to' => $week->addDays(6)->toDateString(),
                'count' => 0, 'delivered' => 0, 'revenue' => 0,
                'current' => $week->eq($weekStart),
            ];
            for ($i = 0; $i < 7; $i++) {
                $day = $week->addDays($i);
                $row = $grouped->get($day->toDateString());
                $count = (int) ($row->order_count ?? 0);
                $revenue = (int) ($row->revenue ?? 0);
                $summary['count'] += $count;
                $summary['delivered'] += $count;
                $summary['revenue'] += $revenue;
                if ($summary['current']) {
                    $daily[] = [
                        'label' => $labels[$i].' '.$day->format('d/m'),
                        'date' => $day->toDateString(),
                        'count' => $count, 'delivered' => $count, 'revenue' => $revenue,
                    ];
                }
            }
            $weekly[] = $summary;
        }

        return [
            'from' => $weekStart->toDateString(),
            'to' => $weekEnd->toDateString(),
            'total' => array_sum(array_column($daily, 'count')),
            'daily' => $daily,
            'weekly' => array_reverse($weekly),
        ];
    }

    /**
     * @return array{
     *   revenue: int,
     *   pending: int,
     *   total: int,
     *   delivered: int,
     *   cancelled: int,
     *   cancellationRate: float,
     *   daily: array<int, array{label: string, date: string, count: int, revenue: int, delivered: int, cancelled: int, pending: int}>,
     *   weekly: array<int, array{from: string, to: string, count: int, delivered: int, revenue: int}>,
     *   topCustomers: array<int, array{name: string, orders: int, spent: string}>,
     *   topFoods: array<int, array{name: string, quantity: int}>,
     *   pendingOrders: array<int, array{id: int, code: string, createdAt: string}>
     * }
     */
    private function getDashboardStats(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $time = $this->revenueTimeSql();
        $baseQuery = Order::query()
            ->where('status', Order::STATUS_DELIVERED)
            ->whereNotNull('paid_at')
            ->whereRaw("({$time}) BETWEEN ? AND ?", [$from, $to]);

        $grouped = (clone $baseQuery)
            ->selectRaw("DATE({$time}) as order_date, COUNT(*) as order_count, SUM(total_price) as revenue")
            ->groupByRaw("DATE({$time})")
            ->get()->keyBy('order_date');

        // Chỉ số vận hành giữ kỳ ngày đặt; tách khỏi số đơn ghi nhận doanh thu.
        $placed = Order::query()->whereBetween('created_at', [$from, $to]);
        $operations = (clone $placed)
            ->selectRaw('DATE(created_at) as order_date')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [Order::STATUS_PENDING])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled', [Order::STATUS_CANCELLED])
            ->groupByRaw('DATE(created_at)')->get()->keyBy('order_date');

        $daily = [];
        $weekly = [];
        $cursor = $from->startOfDay();
        $lastDay = $to->startOfDay();
        while ($cursor->lte($lastDay)) {
            $date = $cursor->toDateString();
            $row = $grouped->get($date);
            $operation = $operations->get($date);
            $day = [
                'label' => $cursor->format('d/m'),
                'date' => $date,
                'count' => (int) ($row->order_count ?? 0),
                'revenue' => (int) ($row->revenue ?? 0),
                'delivered' => (int) ($row->order_count ?? 0),
                'cancelled' => (int) ($operation->cancelled ?? 0),
                'pending' => (int) ($operation->pending ?? 0),
            ];
            $daily[] = $day;
            $week = $cursor->startOfWeek(\Carbon\CarbonInterface::MONDAY)->toDateString();
            if (!isset($weekly[$week])) {
                $weekly[$week] = ['from' => $date, 'to' => $date, 'count' => 0, 'delivered' => 0, 'revenue' => 0];
            }
            $weekly[$week]['to'] = $date;
            foreach (['count', 'delivered', 'revenue'] as $key) {
                $weekly[$week][$key] += $day[$key];
            }
            $cursor = $cursor->addDay();
        }
        $revenue = array_sum(array_column($daily, 'revenue'));
        $total = array_sum(array_column($daily, 'count'));
        $pending = array_sum(array_column($daily, 'pending'));
        $delivered = array_sum(array_column($daily, 'delivered'));
        $cancelled = array_sum(array_column($daily, 'cancelled'));
        $placedCount = (clone $placed)->count();
        $cancellationRate = $placedCount > 0 ? round($cancelled * 100 / $placedCount, 1) : 0.0;

        // Xếp hạng toàn thời gian, chỉ tính đơn đã nhận món và đã thanh toán.
        $topCustomers = Order::query()
            ->leftJoin('users', 'users.id_user', '=', 'orders.id_user')
            ->where('orders.status', Order::STATUS_DELIVERED)
            ->whereNotNull('orders.paid_at')
            ->selectRaw('orders.id_user, COALESCE(users.name, MAX(orders.customer_name)) as customer_name, COUNT(*) as order_count, SUM(orders.total_price) as total_spent')
            ->groupBy('orders.id_user', 'users.name')
            ->orderByDesc('total_spent')
            ->orderBy('orders.id_user')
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
            ->whereNotNull('orders.paid_at')
            ->where('orders.status', Order::STATUS_DELIVERED)
            ->selectRaw('products.name, SUM(order_details.quantity) as total_quantity')
            ->groupBy('products.id_product', 'products.name')
            ->orderByDesc('total_quantity')
            ->orderBy('products.id_product')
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
            'weekly' => array_values($weekly), // Phân nhóm trong kỳ lọc, dùng cho CSV.
            'calendarWeek' => $this->getCalendarWeekStats(),
            'lifetime' => $this->getLifetimeStats(),
            'topCustomers' => $topCustomers,
            'topFoods' => $topFoods,
            'pendingOrders' => $pendingOrders,
        ];
    }

    // Tổng quan toàn hệ thống, độc lập với kỳ lọc và tuần lịch.
    private function getLifetimeStats(): array
    {
        $row = Order::query()
            ->selectRaw('COUNT(*) as placed_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? AND paid_at IS NOT NULL THEN total_price ELSE 0 END), 0) as revenue', [Order::STATUS_DELIVERED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? AND paid_at IS NOT NULL THEN 1 ELSE 0 END), 0) as completed_count', [Order::STATUS_DELIVERED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_count', [Order::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as cancelled_count', [Order::STATUS_CANCELLED])
            ->first();

        $placed = (int) $row->placed_count;
        $cancelled = (int) $row->cancelled_count;

        return [
            'revenue' => (int) $row->revenue,
            'pending' => (int) $row->pending_count,
            'total' => (int) $row->completed_count,
            'cancellationRate' => $placed > 0 ? round($cancelled * 100 / $placed, 1) : 0.0,
        ];
    }

    public function orderChanges(): JsonResponse
    {
        return response()->json(['version' => DashboardOrderChanges::version()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function orders(Request $request): View
    {
        $orderChangesVersion = DashboardOrderChanges::version();
        $status = $request->query('status');
        abort_if(
            $status !== null
                && (! is_string($status) || ! ctype_digit($status) || (! array_key_exists((int) $status, self::ORDER_STATUS_FILTERS) && (int) $status !== self::FILTER_PENDING_REFUND)),
            400,
            'Trạng thái đơn hàng không hợp lệ.'
        );

        $sort = $request->query('sort', 'newest');
        abort_unless(
            is_string($sort) && in_array($sort, ['newest', 'highest'], true),
            400,
            'Kiểu sắp xếp đơn hàng không hợp lệ.'
        );

        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($validated['search'] ?? '');
        $ordersQuery = Order::query()->with('user');

        if ($search !== '') {
            $hasDiacritics = \Illuminate\Support\Str::ascii($search, 'vi') !== $search;
            $collation = $hasDiacritics ? 'utf8mb4_bin' : 'utf8mb4_unicode_ci';
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $pattern = '%'.$escaped.'%';
            $code = strtoupper(ltrim($search, '#'));
            $ordersQuery->where(function ($query) use ($pattern, $collation, $code): void {
                $query->whereRaw(
                    "LOWER(CONVERT(customer_name USING utf8mb4)) COLLATE {$collation} LIKE LOWER(CONVERT(? USING utf8mb4)) COLLATE {$collation} ESCAPE '!'",
                    [$pattern]
                )->orWhereRaw("customer_phone LIKE ? ESCAPE '!'", [$pattern]);

                if (preg_match('/^DH[0-9]*$/D', $code)) {
                    $query->orWhereRaw(
                        "CONCAT('DH', LPAD(CAST(id_order AS CHAR), GREATEST(3, CHAR_LENGTH(CAST(id_order AS CHAR))), '0')) LIKE ?",
                        [$code.'%']
                    );
                    if (preg_match('/^DH([0-9]+)$/D', $code, $matches)) {
                        $query->orWhere('id_order', ltrim($matches[1], '0') ?: '0');
                    }
                } elseif (ctype_digit($code)) {
                    $query->orWhere('id_order', ltrim($code, '0') ?: '0');
                }
            });
        }

        if ($status !== null && (int) $status === self::FILTER_PENDING_REFUND) {
            $ordersQuery->where('status', Order::STATUS_CANCELLED)
                ->where('method', Order::PAYMENT_BANK_TRANSFER)
                ->whereNotNull('paid_at')->whereNull('refunded_at');
        } elseif ($status !== null) {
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
            ->through(function (Order $order) use ($request) {
                $legacyValues = [
                    'id' => $order->id_order,
                    'code' => 'DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT),
                    'date' => $order->created_at?->format('d/m/Y H:i') ?? '',
                    'customer' => $order->customer_name,
                    'payment' => (int) $order->method === Order::PAYMENT_BANK_TRANSFER ? 'Chuyển khoản' : 'Tiền mặt',
                    'updated' => $order->updated_at?->format('d/m/Y H:i') ?? '',
                    'total' => number_format($order->total_price, 0, ',', '.').' đ',
                    'status' => $order->statusLabel(),
                    'statusCode' => $order->status,
                    'allowedStatuses' => $this->allowedOrderStatuses($order, (int) $request->session()->get('user_role') === 1),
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
                            'paymentStatusLabel' => !$this->order->isBankTransfer() && (int) $this->order->status === Order::STATUS_DELIVERED
                                ? ($this->order->paid_at !== null ? 'Đã thanh toán' : 'Chờ xác nhận thanh toán')
                                : $this->order->paymentStatusLabel(),
                            'allowedStatuses' => $this->legacyValues['allowedStatuses'],
                            default => $this->order->{$name},
                        };
                    }

                    public function __isset(string $name): bool
                    {
                        return $this->__get($name) !== null;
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
            'orderChangesVersion' => $orderChangesVersion,
            'orders' => $orders,
            'orderStatuses' => self::ORDER_STATUS_OPTIONS,
            'orderStatusLabels' => self::ORDER_STATUS_OPTIONS + [Order::STATUS_AWAITING_PAYMENT => 'Chờ thanh toán'],
            'orderStatusFilters' => self::ORDER_STATUS_FILTERS,
            'orderStatusClasses' => self::ORDER_STATUS_CLASSES,
            'finalOrderStatuses' => self::FINAL_ORDER_STATUSES,
            'activeStatus' => $status,
            'sort' => $sort,
            'search' => $search,
        ]);
    }

    public function showOrder(int $id): View
    {
        $orderChangesVersion = DashboardOrderChanges::version();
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
            'orderChangesVersion' => $orderChangesVersion,
            'order' => $order,
            'orderCode' => 'DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT),
            'items' => $items,
            'itemTotal' => $itemTotal,
            'statusLabel' => $order->statusLabel(),
            'statusClass' => self::ORDER_STATUS_CLASSES[$order->status] ?? 'status-unknown',
            'allowedStatuses' => $this->allowedOrderStatuses($order, (int) session('user_role') === 1),
        ]);
    }

public function confirmRefund(Request $request, Order $order): RedirectResponse
    {
        $actorId = (int) $request->session()->get('user_id');
        $role = (int) $request->session()->get('user_role', -1);
        abort_unless($actorId && $role === 1
            && User::query()->where('id_user', $actorId)->where('role', 1)->where('status', 1)->exists(), 403);
        $data = $request->validate([
            'refund_reference' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'refund_amount' => ['required', 'integer', 'min:1'],
            'recipient_verified' => ['accepted'],
        ], [
            'refund_reference.required' => 'Vui lòng nhập mã tham chiếu giao dịch tiền ra.',
            'refund_amount.integer' => 'Số tiền phải là số nguyên VNĐ.',
            'recipient_verified.accepted' => 'Cần đối chiếu tài khoản người nhận với chứng từ ngân hàng.',
        ]);
        $redirect = redirect()->route('admin.orders.show', $order);
        if (!$order->needsRefund()) {
            return $redirect->with('error', 'Đơn không đủ điều kiện hoàn tiền hoặc đã hoàn tiền.');
        }
        if ((int) $data['refund_amount'] !== (int) $order->total_price) {
            return $redirect->with('error', 'Số tiền hoàn phải đúng số tiền đơn hàng.');
        }
        try {
            $reference = \App\Support\RefundReconciliation::verify($order, trim($data['refund_reference']), (int) $data['refund_amount']);
        } catch (\RuntimeException $e) {
            return $redirect->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return $redirect->with('error', 'Không thể xác minh giao dịch với SePay. Chưa ghi nhận hoàn tiền.');
        }
        try {
            $confirmed = DB::transaction(function () use ($order, $reference, $actorId, $data) {
                $current = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
                if (!$current->needsRefund()
                    || (int) $current->total_price !== (int) $data['refund_amount']
                    || (string) $current->sepay_transaction_id !== (string) $order->sepay_transaction_id) return false;
                if (Order::query()->where('refund_reference', $reference)->exists()) return false;
                $current->refunded_at = now();
                $current->refund_reference = $reference;
                $current->refund_confirmed_by = $actorId;
                $current->saveOrFail();
                return true;
            });
        } catch (UniqueConstraintViolationException) {
            return $redirect->with('error', 'Mã giao dịch hoàn tiền đã được sử dụng.');
        }
        if (!$confirmed) return $redirect->with('error', 'Đơn đã thay đổi hoặc mã giao dịch đã được sử dụng.');
        DashboardOrderChanges::publish();
        return $redirect->with('success', 'Đối soát SePay thành công. Đã ghi nhận hoàn tiền.');
    }

    // Dùng chung quy tắc chuyển trạng thái cho giao diện và Controller.
    private function allowedOrderStatuses(Order $order, bool $isAdmin): array
    {
        $status = (int) $order->status;
        $allowed = match ($status) {
            Order::STATUS_PENDING => [Order::STATUS_PREPARING],
            Order::STATUS_PREPARING => [Order::STATUS_DELIVERING],
            Order::STATUS_DELIVERING => [Order::STATUS_AWAITING_RECEIPT],
            Order::STATUS_AWAITING_RECEIPT => [], // Chỉ khách xác nhận nhận món.
            default => [],
        };

        if ($order->isBankTransfer() && ! $order->isPaid()) {
            $allowed = [];
        }

        // Staff được hủy đơn chuyển khoản trước khi giao xong; chỉ Admin được đối soát hoàn tiền.
        if (in_array($status, [Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PENDING,
            Order::STATUS_PREPARING, Order::STATUS_DELIVERING], true)
            && ($isAdmin || $order->paid_at === null || $order->isBankTransfer())) {
            $allowed[] = Order::STATUS_CANCELLED;
        }

        return $allowed;
    }

    private function confirmCodPayment(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $actorId = $request->session()->get('user_id');
        $role = (int) $request->session()->get('user_role', -1);
        abort_unless($actorId && in_array($role, [1, 2], true)
            && User::query()->where('id_user', $actorId)->where('role', $role)->where('status', 1)->exists(), 403);

        $result = DB::transaction(function () use ($order, $actorId) {
            $current = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            if ((int) $current->method !== Order::PAYMENT_COD || (int) $current->status !== Order::STATUS_DELIVERED) {
                return ['error' => 'Chỉ xác nhận tiền mặt cho đơn COD đã nhận món.'];
            }
            if ($current->paid_at !== null) {
                return ['changed' => false];
            }
            $current->paid_at = now();
            $current->payment_confirmed_by = $actorId;
            $current->saveOrFail();
            return ['changed' => true];
        });

        if (isset($result['error'])) {
            return $this->statusUpdateFailure($request, $result['error']);
        }
        if ($result['changed']) {
            DashboardOrderChanges::publish();
        }
        $message = $result['changed'] ? 'Đã xác nhận nhận tiền COD và ghi nhận doanh thu.' : 'Đơn hàng đã được xác nhận thanh toán trước đó.';
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }
        return back()->with('success', $message);
    }

    public function updateOrderStatus(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        if ($request->input('action') === 'confirm_cod_payment') {
            return $this->confirmCodPayment($request, $order);
        }

        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::in(array_keys(self::ORDER_STATUS_OPTIONS))],
            'expected_status' => ['nullable', 'integer', Rule::in(array_merge(
                array_keys(self::ORDER_STATUS_OPTIONS), [Order::STATUS_AWAITING_PAYMENT]
            ))],
        ]);

        $newStatus = (int) $validated['status'];
        $isAdmin = (int) $request->session()->get('user_role') === 1;

        $result = DB::transaction(function () use ($order, $validated, $newStatus, $isAdmin) {
            $current = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $status = (int) $current->status;

            if (isset($validated['expected_status']) && $status !== (int) $validated['expected_status']) {
                return ['error' => 'Đơn hàng vừa được cập nhật. Vui lòng tải lại trang.'];
            }

            if (in_array($status, self::FINAL_ORDER_STATUSES, true)) {
                return ['error' => 'Đơn đã nhận món hoặc đã hủy, không thể thay đổi trạng thái.'];
            }

            if (! in_array($newStatus, $this->allowedOrderStatuses($current, $isAdmin), true)) {
                if ($current->isBankTransfer() && ! $current->isPaid() && $newStatus !== Order::STATUS_CANCELLED) {
                    return ['error' => 'Đơn chuyển khoản cần được thanh toán trước khi nhận đơn.'];
                }
                if ($current->paid_at !== null && $newStatus === Order::STATUS_CANCELLED && ! $isAdmin) {
                    return ['error' => 'Bạn không có quyền hủy đơn tiền mặt đã ghi nhận thanh toán.'];
                }
                return ['error' => 'Không thể chuyển sang trạng thái này. Vui lòng xử lý đơn theo đúng trình tự.'];
            }

            $current->status = $newStatus;
            $current->saveOrFail();

            return ['order' => $current];
        });

        if (isset($result['error'])) {
            return $this->statusUpdateFailure($request, $result['error']);
        }

        $order = $result['order'];
        DashboardOrderChanges::publish();

        if (! $request->expectsJson()) {
            if ($order->needsRefund()) {
                return redirect()->route('admin.orders.show', $order)
                    ->with('success', 'Đã hủy đơn. Đơn đang chờ hoàn tiền cho khách.');
            }
            return redirect()->route('admin.orders.index')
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
            ->orderByDesc('id_user');

        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($validated['search'] ?? '');
        if ($search !== '') {
            // So khớp đúng dấu, không phân biệt hoa thường, không tìm gần đúng.
            $code = strtoupper(ltrim($search, '#'));
            if (preg_match('/^KH([0-9]+)$/D', $code, $matches)) {
                $customersQuery->where('id_user', ltrim($matches[1], '0') ?: '0');
            } else {
                $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
                $pattern = '%'.$literal.'%';
                $customersQuery->where(function ($query) use ($pattern): void {
                    foreach (['name', 'email', 'phone', 'address'] as $column) {
                        $query->orWhereRaw(
                            "LOWER(CONVERT({$column} USING utf8mb4)) COLLATE utf8mb4_bin LIKE LOWER(CONVERT(? USING utf8mb4)) COLLATE utf8mb4_bin ESCAPE '!'",
                            [$pattern]
                        );
                    }
                });
            }
        }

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
            'search' => $search,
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
