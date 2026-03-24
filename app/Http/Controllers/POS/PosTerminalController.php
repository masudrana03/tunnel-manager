<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Http\Requests\POS\CheckoutRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PosTerminalController extends Controller
{
    public function index(): Response
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $products = Product::where('is_active', true)
            ->with('category')
            ->orderBy('name')
            ->get();

        $heldOrders = Order::where('cashier_id', auth()->id())
            ->where('status', 'held')
            ->with(['customer', 'orderItems'])
            ->latest()
            ->get();

        $recentTransactions = Order::where('cashier_id', auth()->id())
            ->where('status', 'completed')
            ->whereDate('created_at', today())
            ->with(['customer', 'payments'])
            ->latest('completed_at')
            ->limit(10)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer?->name ?? 'Walk-in',
                    'total' => $order->total,
                    'payment_method' => $order->payments->first()?->method ?? 'N/A',
                    'completed_at' => $order->completed_at?->format('H:i'),
                ];
            });

        return Inertia::render('admin/pos/terminal', [
            'categories' => $categories,
            'products' => $products,
            'heldOrders' => $heldOrders,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $order = DB::transaction(function () use ($validated) {
            $orderNumber = 'POS-'.Str::upper(Str::random(8));
            $customer = null;

            if ($validated['customer_id']) {
                $customer = Customer::find($validated['customer_id']);
            }

            // Calculate totals excluding loyalty_points and store_credit payments for points calculation
            $regularPaymentTotal = collect($validated['payments'])
                ->filter(fn ($p) => ! in_array($p['method'], ['loyalty_points', 'store_credit']))
                ->sum('amount');

            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => $validated['customer_id'],
                'status' => 'completed',
                'subtotal' => collect($validated['items'])->sum(fn ($item) => $item['quantity'] * $item['unit_price']),
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'tax_amount' => $validated['tax_amount'] ?? 0,
                'total' => collect($validated['payments'])->sum('amount'),
                'notes' => $validated['note'] ?? null,
                'cashier_id' => auth()->id(),
                'completed_at' => now(),
            ]);

            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'line_total' => ($item['unit_price'] * $item['quantity']) - ($item['discount_amount'] ?? 0),
                ]);

                if ($product && $product->is_trackable) {
                    $newQuantity = $product->stock_quantity - $item['quantity'];
                    $product->update(['stock_quantity' => $newQuantity]);

                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'type' => 'sale',
                        'quantity_change' => -$item['quantity'],
                        'quantity_after' => $newQuantity,
                        'note' => "Sale #{$orderNumber}",
                        'user_id' => auth()->id(),
                        'order_id' => $order->id,
                    ]);
                }
            }

            // Handle split payments
            foreach ($validated['payments'] as $payment) {
                $paymentAmount = $payment['amount'];

                // Handle store credit payment
                if ($payment['method'] === 'store_credit') {
                    if (! $customer) {
                        throw new \Exception('Customer is required for store credit payment.');
                    }
                    if ($customer->store_credit < $paymentAmount) {
                        throw new \Exception('Insufficient store credit.');
                    }
                    $customer->decrement('store_credit', $paymentAmount);
                }

                // Handle loyalty points redemption (100 points = 1 currency unit)
                if ($payment['method'] === 'loyalty_points') {
                    if (! $customer) {
                        throw new \Exception('Customer is required for loyalty points redemption.');
                    }
                    $pointsNeeded = $paymentAmount * 100;
                    if ($customer->loyalty_points < $pointsNeeded) {
                        throw new \Exception('Insufficient loyalty points.');
                    }
                    $customer->decrement('loyalty_points', $pointsNeeded);
                }

                Payment::create([
                    'order_id' => $order->id,
                    'method' => $payment['method'],
                    'amount' => $paymentAmount,
                    'reference' => $payment['reference'] ?? null,
                ]);
            }

            // Earn loyalty points (1 point per currency unit spent on regular payments)
            if ($customer) {
                $loyaltyPointsEarned = (int) floor($regularPaymentTotal);
                if ($loyaltyPointsEarned > 0) {
                    $customer->increment('loyalty_points', $loyaltyPointsEarned);
                }
            }

            return $order;
        });

        return redirect()->route('pos.orders.show', $order)
            ->with('success', "Order {$order->order_number} completed successfully!");
    }

    public function receipt(Order $order): Response
    {
        $order->load(['orderItems', 'payments', 'customer', 'cashier']);

        return Inertia::render('admin/pos/receipt', [
            'order' => $order,
        ]);
    }

    public function void(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === 'voided') {
            return back()->with('error', 'Order is already voided.');
        }

        DB::transaction(function () use ($order) {
            $order->update([
                'status' => 'voided',
                'voided_at' => now(),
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
                        'note' => "Voided order #{$order->order_number}",
                        'user_id' => auth()->id(),
                        'order_id' => $order->id,
                    ]);
                }
            }
        });

        return back()->with('success', 'Order voided successfully.');
    }

    public function hold(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'customer_id' => 'nullable|exists:customers,id',
            'notes' => 'nullable|string',
        ]);

        $order = Order::create([
            'order_number' => 'HOLD-'.Str::upper(Str::random(8)),
            'customer_id' => $validated['customer_id'],
            'status' => 'held',
            'subtotal' => 0,
            'tax_amount' => 0,
            'total' => 0,
            'notes' => $validated['notes'] ?? null,
            'cashier_id' => auth()->id(),
        ]);

        foreach ($validated['items'] as $item) {
            $product = Product::find($item['product_id']);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'unit_price' => $item['unit_price'],
                'quantity' => $item['quantity'],
                'line_total' => $item['unit_price'] * $item['quantity'],
            ]);
        }

        return response()->json($order->load('orderItems'));
    }

    public function resume(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $order = Order::where('id', $validated['order_id'])
            ->where('cashier_id', auth()->id())
            ->where('status', 'held')
            ->with(['orderItems.product', 'customer'])
            ->firstOrFail();

        $cartItems = $order->orderItems->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'product' => $item->product,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ];
        });

        $order->delete();

        return response()->json([
            'items' => $cartItems,
            'customer' => $order->customer,
            'notes' => $order->notes,
        ]);
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $query = $request->get('query', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $products = Product::where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('sku', 'like', "%{$query}%")
                    ->orWhere('barcode', 'like', "%{$query}%");
            })
            ->with('category')
            ->limit(20)
            ->get();

        return response()->json($products);
    }

    public function history(Request $request): Response
    {
        $orders = Order::query()
            ->with(['customer', 'payments'])
            ->latest()
            ->paginate(20);

        return Inertia::render('admin/pos/history', [
            'orders' => $orders,
        ]);
    }
}
