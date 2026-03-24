<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Http\Requests\POS\RefundRequest;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $query = Order::with(['customer', 'cashier', 'payments'])
            ->withCount('orderItems');

        $status = $request->query('status');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = $request->query('search');

        if ($status) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        return Inertia::render('admin/pos/orders', [
            'orders' => $orders,
            'filters' => [
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'search' => $search,
            ],
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['orderItems.product', 'payments', 'customer', 'cashier']);

        return response()->json($order);
    }

    public function refund(RefundRequest $request, Order $order): JsonResponse
    {
        if ($order->status !== 'completed') {
            return response()->json(['error' => 'Only completed orders can be refunded.'], 400);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($order, $validated) {
            $order->update(['status' => 'refunded']);

            Payment::create([
                'order_id' => $order->id,
                'method' => 'refund',
                'amount' => -$order->total,
                'reference' => $validated['reason'] ?? 'Refund',
            ]);

            foreach ($order->orderItems as $item) {
                $product = $item->product;
                if ($product && $product->is_trackable) {
                    $newQuantity = $product->stock_quantity + $item->quantity;
                    $product->update(['stock_quantity' => $newQuantity]);

                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'type' => 'return',
                        'quantity_change' => $item->quantity,
                        'quantity_after' => $newQuantity,
                        'note' => "Refund for order #{$order->order_number}",
                        'user_id' => auth()->id(),
                        'order_id' => $order->id,
                    ]);
                }
            }

            if ($order->customer) {
                $pointsToDeduct = (int) floor($order->total);
                $order->customer->decrement('loyalty_points', $pointsToDeduct);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Order refunded successfully.',
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $query = Order::query();

        $status = $request->query('status');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if ($status) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $orders = $query->with(['customer', 'cashier'])->get();

        $filename = 'orders-'.now()->format('Y-m-d').'.csv';
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['Order Number', 'Date', 'Customer', 'Cashier', 'Status', 'Total']);

        foreach ($orders as $order) {
            fputcsv($handle, [
                $order->order_number,
                $order->created_at->format('Y-m-d H:i:s'),
                $order->customer?->name ?? 'Walk-in',
                $order->cashier?->name ?? 'Unknown',
                $order->status,
                $order->total,
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return Response::make($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename={$filename}",
        ]);
    }
}
