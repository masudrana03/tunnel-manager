<?php

namespace App\Http\Controllers\POS;

use App\Http\Controllers\Controller;
use App\Http\Requests\POS\AdjustStockRequest;
use App\Http\Requests\POS\StoreProductRequest;
use App\Http\Requests\POS\UpdateProductRequest;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Product::with('category');

        $search = $request->query('search');
        $categoryId = $request->query('category_id');
        $status = $request->query('status');
        $lowStock = $request->query('low_stock');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($lowStock) {
            $query->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        }

        $products = $query->orderBy('name')->paginate(20)->withQueryString();

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return Inertia::render('admin/pos/products', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'status' => $status,
                'low_stock' => $lowStock,
            ],
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $validated['image_path'] = $path;
        }

        Product::create($validated);

        return back()->with('success', 'Product created successfully!');
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $path = $request->file('image')->store('products', 'public');
            $validated['image_path'] = $path;
        }

        $product->update($validated);

        return back()->with('success', 'Product updated successfully!');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', 'Product deleted successfully!');
    }

    public function bulkImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'csv' => 'required|file|mimes:csv,txt',
        ]);

        $file = $validated['csv'];
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);

        $imported = 0;
        $errors = [];

        DB::beginTransaction();

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);

            try {
                Product::create([
                    'name' => $data['name'] ?? null,
                    'sku' => $data['sku'] ?? uniqid(),
                    'barcode' => $data['barcode'] ?? null,
                    'category_id' => $data['category_id'] ?? null,
                    'price' => $data['price'] ?? 0,
                    'cost_price' => $data['cost_price'] ?? null,
                    'stock_quantity' => $data['stock_quantity'] ?? 0,
                    'low_stock_threshold' => $data['low_stock_threshold'] ?? 5,
                    'description' => $data['description'] ?? null,
                    'is_active' => $data['is_active'] ?? true,
                    'is_trackable' => $data['is_trackable'] ?? true,
                ]);

                $imported++;
            } catch (\Exception $e) {
                $errors[] = 'Row '.($imported + 1).': '.$e->getMessage();
            }
        }

        fclose($handle);

        DB::commit();

        return response()->json([
            'imported' => $imported,
            'errors' => $errors,
        ]);
    }

    public function adjustStock(AdjustStockRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        $quantityChange = $validated['quantity_change'];
        $newQuantity = $product->stock_quantity + $quantityChange;

        DB::transaction(function () use ($product, $validated, $quantityChange, $newQuantity) {
            $product->update(['stock_quantity' => $newQuantity]);

            InventoryMovement::create([
                'product_id' => $product->id,
                'type' => $validated['type'],
                'quantity_change' => $quantityChange,
                'quantity_after' => $newQuantity,
                'note' => $validated['note'] ?? null,
                'user_id' => auth()->id(),
            ]);
        });

        return back()->with('success', 'Stock adjusted successfully!');
    }
}
