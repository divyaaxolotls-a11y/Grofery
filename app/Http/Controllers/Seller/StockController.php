<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\StoreProductVariant;
use App\Models\OrderItem;
use App\Enums\Order\OrderItemStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Types\Api\ApiResponseType;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(): View
    {
        $page = 'stock';
        $columns = [
            ['data' => 'product', 'name' => 'product', 'title' => 'Product'],
            ['data' => 'sku', 'name' => 'sku', 'title' => 'SKU'],
            ['data' => 'min_qty', 'name' => 'min_qty', 'title' => 'Min Qty'], // New Column
            ['data' => 'current_stock', 'name' => 'current_stock', 'title' => 'Current Stock'],
            ['data' => 'total_sold', 'name' => 'total_sold', 'title' => 'Total Sold'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status'],
            ['data' => 'action', 'name' => 'action', 'title' => 'Action', 'orderable' => false], // New Column
        ];

        return view('seller.stock.index', compact('page', 'columns'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $seller = auth()->user()->seller();
        $storeId = $seller->stores->first()->id ?? 0;

        $query = StoreProductVariant::where('store_id', $storeId)
            ->with(['productVariant.product'])
            ->get();

        $data = $query->map(function ($row) {
            $totalSold = OrderItem::where('product_variant_id', $row->product_variant_id)
                ->where('store_id', $row->store_id)
                ->where('status', OrderItemStatusEnum::DELIVERED())
                ->sum('quantity');

            // Use the product's minimum_order_quantity as the "Min Qty"
            $minQty = (int)($row->productVariant->product->minimum_order_quantity ?? 1);
            $stock = (int)$row->stock;
            $isLow = $stock <= $minQty;

            return [
                'product' => ($row->productVariant->product->title ?? 'N/A') . ' - ' . ($row->productVariant->title ?? ''),
                'sku' => $row->sku ?? '-',
                'min_qty' => $minQty,
                'current_stock' => $stock,
                'total_sold' => (float)$totalSold,
                'status' => $isLow 
                    ? '<span class="badge bg-red-lt">Low Stock</span>' 
                    : '<span class="badge bg-green-lt">In Stock</span>',
                'action' => '<button class="btn btn-sm btn-primary edit-stock-btn" 
                                data-id="'.$row->id.'" 
                                data-product="'.($row->productVariant->product->title ?? 'Product').'" 
                                data-stock="'.$stock.'">
                                <i class="ti ti-edit"></i> Edit Stock
                             </button>'
            ];
        });

        return response()->json(['data' => $data]);
    }

    // New Method to handle stock update
    public function updateStock(Request $request): JsonResponse
    {
        $request->validate([
            'id' => 'required|exists:store_product_variants,id',
            'stock' => 'required|integer|min:0'
        ]);

        $variant = StoreProductVariant::findOrFail($request->id);
        $variant->update(['stock' => $request->stock]);

        return response()->json(['success' => true, 'message' => 'Stock updated successfully!']);
    }
}