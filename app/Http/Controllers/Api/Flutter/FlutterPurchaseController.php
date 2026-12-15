<?php

namespace App\Http\Controllers\Api\Flutter;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchasePOSController;
use App\Models\Account;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Vendor;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class FlutterPurchaseController extends Controller
{
    /**
     * GET /api/v1/flutter/purchases
     * List purchases with optional filters (status, from_date, to_date, bill_no, vendor_id, per_page).
     */
    public function index(Request $request)
    {
        $query = Purchase::with(['branch', 'warehouse', 'vendor', 'items.product', 'returns']);

        if ($request->filled('status') && $request->status !== 'all') {
            if (in_array($request->status, ['approved', 'received'])) {
                $query->whereIn('status_purchase', ['approved', 'received']);
            } elseif (in_array($request->status, ['draft', 'pending'])) {
                $query->whereIn('status_purchase', ['draft', 'pending']);
            } else {
                $query->where('status_purchase', $request->status);
            }
        }

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('purchase_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('purchase_date', '<=', $request->to_date);
        }

        if ($request->filled('bill_no')) {
            $billNo = $request->bill_no;
            $query->where(function ($q) use ($billNo) {
                $q->where('invoice_no', 'like', "%{$billNo}%")
                    ->orWhere('id', 'like', "%{$billNo}%");
            });
        }

        $perPage = (int) $request->get('per_page', 20);
        $purchases = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $purchases,
        ]);
    }

    /**
     * GET /api/v1/flutter/purchases/{id}
     * Get single purchase details with items, vendor, warehouse, and returns.
     */
    public function show($id)
    {
        $purchase = Purchase::with(['branch', 'warehouse', 'vendor', 'items.product', 'returns'])
            ->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $purchase,
        ]);
    }

    /**
     * POST /api/v1/flutter/purchases
     * Create a purchase using existing PurchaseController::store logic.
     */
    public function store(Request $request)
    {
        $request->headers->set('Accept', 'application/json');
        return app(PurchaseController::class)->store($request);
    }

    /**
     * DELETE /api/v1/flutter/purchases/{id}
     * Delete a purchase using existing PurchaseController::destroy logic.
     */
    public function destroy(Request $request, $id)
    {
        $request->headers->set('Accept', 'application/json');
        return app(PurchaseController::class)->destroy($id);
    }

    /**
     * GET /api/v1/flutter/purchase-pos/init
     * Return initial data needed for Purchase POS screen (vendors, warehouses, accounts, active products).
     */
    public function posInit(Request $request)
    {
        $vendors = Vendor::where('status', 1)->orderBy('name')->get(['id', 'name', 'phone', 'category']);
        $warehouses = Warehouse::orderBy('warehouse_name')->get(['id', 'warehouse_name']);
        $accounts = Account::orderBy('title')->get(['id', 'title', 'account_code']);

        $productsQuery = Product::where('is_active', true)->with('warehouseStocks');
        if ($request->filled('search')) {
            $search = $request->search;
            $productsQuery->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                    ->orWhere('item_code', 'like', "%{$search}%")
                    ->orWhere('barcode_path', 'like', "%{$search}%");
            });
        }

        $products = $productsQuery->orderBy('item_name')->limit(100)->get();

        return response()->json([
            'status' => true,
            'data' => [
                'vendors' => $vendors,
                'warehouses' => $warehouses,
                'accounts' => $accounts,
                'products' => $products,
            ],
        ]);
    }

    /**
     * POST /api/v1/flutter/purchase-pos/store
     * Store a Purchase POS transaction using existing PurchasePOSController::store logic.
     */
    public function posStore(Request $request)
    {
        $request->headers->set('Accept', 'application/json');
        return app(PurchasePOSController::class)->store($request);
    }
}
