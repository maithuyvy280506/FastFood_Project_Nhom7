<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPageController extends Controller
{
    private const ORDER_STATUS_OPTIONS = [
        0 => 'Chờ xác nhận',
        4 => 'Đang chuẩn bị',
        5 => 'Đang giao',
        1 => 'Đã giao',
        2 => 'Đã hủy',
    ];

    private const ORDER_STATUS_LABELS = [
        0 => 'Chờ xác nhận',
        1 => 'Đã giao',
        2 => 'Đã hủy',
        3 => 'Đã giao',
        4 => 'Đang chuẩn bị',
        5 => 'Đang giao',
    ];

    private const ORDER_STATUS_CLASSES = [
        0 => 'status-pending',
        4 => 'status-preparing',
        5 => 'status-delivering',
        1 => 'status-delivered',
        2 => 'status-cancelled',
        3 => 'status-delivered',
    ];

    private const FINAL_ORDER_STATUSES = [1, 2, 3];

    private function orderStatusLabel(int $status): string
    {
        return self::ORDER_STATUS_LABELS[$status] ?? 'Không xác định';
    }

    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'pendingOrders' => [
                ['code' => 'DH070', 'createdAt' => '08/11 16:10'],
                ['code' => 'DH069', 'createdAt' => '28/10 21:00'],
                ['code' => 'DH067', 'createdAt' => '28/10 14:11'],
                ['code' => 'DH063', 'createdAt' => '24/10 18:38'],
                ['code' => 'DH062', 'createdAt' => '22/10 09:58'],
            ],
            'topDrivers' => [
                ['name' => 'Dương Văn Long', 'orders' => 28],
                ['name' => 'Phạm Thị Hằng', 'orders' => 24],
                ['name' => 'Nguyễn Minh Khoa', 'orders' => 19],
            ],
            'topCustomers' => [
                ['name' => 'Mai Thúy Vy', 'orders' => 12, 'spent' => '2,450,000 đ'],
                ['name' => 'Nguyễn Văn An', 'orders' => 8, 'spent' => '1,620,000 đ'],
                ['name' => 'Trần Thị Bình', 'orders' => 7, 'spent' => '1,180,000 đ'],
            ],
            'topFoods' => [
                ['name' => 'Gà rán sốt cay', 'quantity' => 85],
                ['name' => 'Burger bò phô mai', 'quantity' => 68],
                ['name' => 'Khoai tây chiên', 'quantity' => 53],
            ],
        ]);
    }

    public function orders(Request $request): View
    {
        $status = $request->query('status');
        abort_if(
            $status !== null && (! is_string($status) || ! array_key_exists($status, self::ORDER_STATUS_OPTIONS)),
            400,
            'Trạng thái đơn hàng không hợp lệ.'
        );

        $sort = $request->query('sort', 'newest');
        abort_unless(in_array($sort, ['newest', 'highest'], true), 400, 'Kiểu sắp xếp đơn hàng không hợp lệ.');

        $ordersQuery = DB::table('orders');

        if ($status !== null) {
            if (in_array((int) $status, [1, 3], true)) {
                $ordersQuery->whereIn('status', [1, 3]);
            } else {
                $ordersQuery->where('status', (int) $status);
            }
        }

        if ($sort === 'highest') {
            $ordersQuery->orderByDesc('total_price');
        } else {
            $ordersQuery->orderByDesc('created_at');
        }

        $orders = $ordersQuery
            ->orderByDesc('id_order')
            ->paginate(10)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderStatuses' => self::ORDER_STATUS_OPTIONS,
            'orderStatusLabels' => self::ORDER_STATUS_LABELS,
            'orderStatusClasses' => self::ORDER_STATUS_CLASSES,
            'finalOrderStatuses' => self::FINAL_ORDER_STATUSES,
            'activeStatus' => $status,
            'sort' => $sort,
        ]);
    }

    public function showOrder(int $id): View
    {
        $order = DB::table('orders')
            ->where('id_order', $id)
            ->first();

        if (! $order) {
            abort(404);
        }

        $items = DB::table('order_details')
            ->join('products', 'products.id_product', '=', 'order_details.id_product')
            ->where('order_details.id_order', $id)
            ->select(
                'products.name',
                'products.image',
                'order_details.quantity',
                'order_details.variants_selected',
                'order_details.price'
            )
            ->get();

        $itemTotal = $items->sum(fn ($item) => (int) $item->price * (int) $item->quantity);

        return view('admin.orders.show', [
            'order' => $order,
            'orderCode' => 'DH'.str_pad((string) $order->id_order, 3, '0', STR_PAD_LEFT),
            'statusLabel' => $this->orderStatusLabel((int) $order->status),
            'statusClass' => self::ORDER_STATUS_CLASSES[(int) $order->status] ?? 'status-unknown',
            'items' => $items,
            'itemTotal' => $itemTotal,
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|integer|in:0,1,2,3,4,5',
        ]);

        $updated = DB::table('orders')
            ->where('id_order', $id)
            ->whereNotIn('status', self::FINAL_ORDER_STATUSES)
            ->update([
                'status' => (int) $validated['status'],
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            $order = DB::table('orders')
                ->where('id_order', $id)
                ->first(['status']);

            if (! $order) {
                abort(404);
            }

            if (in_array((int) $order->status, self::FINAL_ORDER_STATUSES, true)) {
                return redirect()
                    ->route('admin.orders.index')
                    ->with('error', 'Đơn đã giao hoặc đã hủy, không thể thay đổi trạng thái.');
            }

            if ((int) $order->status !== (int) $validated['status']) {
                abort(409, 'Đơn hàng vừa được cập nhật. Vui lòng tải lại trang.');
            }
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'Cập nhật trạng thái đơn hàng thành công!');
    }

    public function customers(Request $request): View
    {
        $status = $request->query('status');
        abort_if(
            $status !== null && ! in_array($status, ['active', 'inactive'], true),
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
}
