<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\DatabaseSearch;
use App\Support\DashboardOrderChanges;
use App\Support\SePay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'integer', 'between:0,6'],
            'sort' => ['nullable', 'in:newest,oldest,price_high,price_low'],
        ]);
        $search = DatabaseSearch::keyword($request);
        $status = isset($filters['status']) ? (int) $filters['status'] : null;
        $sort = $filters['sort'] ?? 'newest';
        $ordersQuery = Order::query()
            ->where('id_user', session('user_id'))
            ->search($search);

        $statusCounts = (clone $ordersQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->pluck('total', 'status');

        if ($status !== null) {
            if (in_array($status, [Order::STATUS_AWAITING_RECEIPT, Order::STATUS_DELIVERED], true)) {
                $ordersQuery->whereIn('status', [Order::STATUS_AWAITING_RECEIPT, Order::STATUS_DELIVERED]);
            } else {
                $ordersQuery->where('status', $status);
            }
            if (! $statusCounts->has($status)) {
                $statusCounts = $statusCounts->put($status, 0)->sortKeys();
            }
        }
        match ($sort) {
            'oldest' => $ordersQuery->oldest('created_at'),
            'price_high' => $ordersQuery->orderByDesc('total_price'),
            'price_low' => $ordersQuery->orderBy('total_price'),
            default => $ordersQuery->latest('created_at'),
        };
        $orders = $ordersQuery->withCount('details')
            ->orderBy('id_order', $sort === 'oldest' ? 'asc' : 'desc')
            ->paginate(10)
            ->withQueryString();
        return view('customer.orders.index', compact('orders', 'search', 'status', 'sort', 'statusCounts'));
    }

    public function show(Order $order): View
    {
        abort_unless((int) $order->id_user === (int) session('user_id'), 404);
        $order->load(['details.product']);
        $bankTransfer = SePay::paymentDetails($order);
        return view('customer.orders.show', compact('order', 'bankTransfer'));
    }

    public function status(Order $order): JsonResponse
    {
        abort_unless((int) $order->id_user === (int) session('user_id'), 404);
        return response()->json([
            'status' => $order->status,
            'statusLabel' => $order->statusLabel(),
            'paymentPaid' => $order->isPaid(),
            'paymentStatus' => $order->paymentStatusLabel(),
            'canBeCancelled' => $order->canBeCancelled(),
            'updatedAt' => $order->updated_at?->toIso8601String(),
            'version' => $order->trackingVersion(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function confirmReceipt(Request $request, Order $order): RedirectResponse
    {
        $userId = (int) $request->session()->get('user_id');
        abort_unless($userId > 0 && (int) $request->session()->get('user_role', -1) === 0, 403);
        abort_unless((int) $order->id_user === $userId, 404);

        $result = DB::transaction(function () use ($order, $userId) {
            $current = Order::query()->whereKey($order->getKey())
                ->where('id_user', $userId)->lockForUpdate()->firstOrFail();
            if ((int) $current->status === Order::STATUS_DELIVERED) {
                return 'already';
            }
            if ((int) $current->status !== Order::STATUS_AWAITING_RECEIPT) {
                return 'invalid';
            }
            if ($current->isBankTransfer() && $current->paid_at === null) {
                return 'unpaid';
            }
            $current->status = Order::STATUS_DELIVERED;
            // COD: không ghi paid_at; Admin/Staff xác nhận tiền ở trang chi tiết.
            // Chuyển khoản: giữ paid_at của SePay; updated_at ghi ngày nhận món.
            $current->saveOrFail();
            return 'confirmed';
        });

        $redirect = redirect()->route('customer.orders.show', $order);
        if ($result === 'invalid') {
            return $redirect->with('error', 'Cửa hàng chưa xác nhận đã giao món.');
        }
        if ($result === 'unpaid') {
            return $redirect->with('error', 'Đơn chuyển khoản chưa được xác nhận thanh toán.');
        }
        if ($result === 'confirmed') {
            DashboardOrderChanges::publish();
        }
        return $redirect->with('success', $result === 'already'
            ? 'Bạn đã xác nhận nhận món trước đó.' : 'Đã xác nhận nhận món thành công. Cảm ơn bạn!');
    }

    public function cancel(Order $order): RedirectResponse
    {
        abort_unless((int) $order->id_user === (int) session('user_id'), 404);
        $cancelled = Order::query()->whereKey($order->getKey())
            ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_AWAITING_PAYMENT])
            ->where(function ($query) {
                $query->whereNull('paid_at')->orWhere('method', Order::PAYMENT_BANK_TRANSFER);
            })
            ->update(['status' => Order::STATUS_CANCELLED]);
        if (! $cancelled) {
            return back()->with('error', 'Đơn hàng đã được xử lý. Vui lòng liên hệ cửa hàng nếu cần hủy.');
        }
        DashboardOrderChanges::publish();
        return redirect()->route('customer.orders.show', $order)->with('success',
            $order->refresh()->needsRefund() ? 'Đã hủy đơn. Vui lòng gửi tài khoản nhận hoàn tiền.' : 'Đơn hàng đã được hủy.');
    }

    public function submitRefundAccount(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->id_user === (int) session('user_id'), 404);
        $account = $request->validate([
            'bank' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'alpha_num:ascii', 'min:3', 'max:34'],
            'account_holder' => ['required', 'string', 'max:100'],
        ]);
        DB::transaction(function () use ($order, $account): void {
            $currentOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            abort_unless($currentOrder->needsRefund() && $currentOrder->refund_account === null, 409);
            $currentOrder->refund_account = $account;
            $currentOrder->save();
        });
        DashboardOrderChanges::publish();
        return redirect()->route('customer.orders.show', $order)->withFragment('bankTransferPayment')
            ->with('success', 'Đã gửi tài khoản nhận hoàn tiền cho cửa hàng.');
    }

    public function reportPayment(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->id_user === (int) session('user_id'), 404);
        $redirect = redirect()->route('customer.orders.show', $order)->withFragment('bankTransferPayment');
        if (! $order->canReportPayment()) {
            return $redirect->with('error', 'Đơn này hiện không cần tra soát chuyển khoản.');
        }
        $validated = $request->validate([
            'payment_report_reference' => ['required', 'string', 'max:100'],
        ]);
        $reported = Order::query()->whereKey($order->getKey())
            ->whereNull('paid_at')
            ->whereNull('payment_reported_at')
            ->toBase()
            ->update([
                'payment_report_reference' => $validated['payment_report_reference'],
                'payment_reported_at' => now(),
            ]);
        if ($reported) {
            DashboardOrderChanges::publish();
        } elseif ($order->refresh()->isPaid()) {
            return $redirect->with('success', 'SePay đã xác nhận khoản chuyển của đơn này.');
        }
        return $redirect->with('success', 'Cửa hàng đã tiếp nhận yêu cầu tra soát chuyển khoản.');
    }
}
