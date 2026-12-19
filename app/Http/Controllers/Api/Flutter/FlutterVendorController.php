<?php

namespace App\Http\Controllers\Api\Flutter;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorLedger;
use App\Services\BalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FlutterVendorController extends Controller
{
    /**
     * GET /api/v1/flutter/vendor-categories
     * List all vendor categories with vendor count.
     */
    public function categories(Request $request)
    {
        $query = VendorCategory::withCount('vendors')
            ->with(['vendors:id,name,category,phone,status,deactivated_at'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', (int) $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json([
            'status' => true,
            'data' => $query->get(),
        ]);
    }

    /**
     * POST /api/v1/flutter/vendor-categories
     * Create or update a vendor category (pass `id` to update).
     */
    public function storeCategory(Request $request)
    {
        $id = $request->id;

        $request->validate([
            'name' => 'required|string|max:150|unique:vendor_categories,name,' . ($id ?? 'NULL') . ',id',
            'description' => 'nullable|string|max:500',
            'status' => 'nullable|in:0,1',
        ]);

        $data = [
            'name' => trim($request->name),
            'description' => $request->description,
            'status' => $request->has('status') ? (int) $request->status : 1,
        ];

        if ($id) {
            $category = VendorCategory::findOrFail($id);
            $oldName = $category->name;
            $category->update($data);

            if ($oldName !== $category->name) {
                Vendor::where('category', $oldName)->update(['category' => $category->name]);
            }

            $message = 'Vendor Category updated successfully.';
        } else {
            $category = VendorCategory::create($data);
            $message = 'Vendor Category created successfully.';
        }

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $category->fresh(),
        ]);
    }

    /**
     * DELETE /api/v1/flutter/vendor-categories/{id}
     */
    public function deleteCategory($id)
    {
        $category = VendorCategory::findOrFail($id);
        Vendor::where('category', $category->name)->update(['category' => null]);
        $category->delete();

        return response()->json([
            'status' => true,
            'message' => 'Vendor Category deleted successfully.',
        ]);
    }

    /**
     * GET /api/v1/flutter/vendors
     * List all vendors with live balance and summary metrics.
     */
    public function vendors(Request $request)
    {
        $query = Vendor::query();

        if ($request->filled('status')) {
            $query->where('status', (int) $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $vendors = $query->orderBy('id', 'desc')->get();
        $balanceService = app(BalanceService::class);
        $endOfWeek = now()->endOfWeek()->format('Y-m-d');

        $activeVendorsCount = 0;
        $totalPayables = 0;
        $dueThisWeekAmount = 0;
        $dueThisWeekCount = 0;

        foreach ($vendors as $v) {
            $v->live_balance = $balanceService->getVendorBalance($v->id);
            if ((int) ($v->status ?? 1) === 1) {
                $activeVendorsCount++;
            }
            if ($v->live_balance > 0) {
                $totalPayables += $v->live_balance;
                $isDue = (!empty($v->payment_due_date) && $v->payment_due_date <= $endOfWeek) || !empty($v->payment_day);
                $v->is_due_this_week = $isDue;
                if ($isDue) {
                    $dueThisWeekAmount += $v->live_balance;
                    $dueThisWeekCount++;
                }
            } else {
                $v->is_due_this_week = false;
            }
        }

        return response()->json([
            'status' => true,
            'summary' => [
                'total_vendors' => $vendors->count(),
                'active_vendors' => $activeVendorsCount,
                'total_payables' => $totalPayables,
                'due_this_week_amount' => $dueThisWeekAmount,
                'due_this_week_count' => $dueThisWeekCount,
            ],
            'data' => $vendors,
        ]);
    }

    /**
     * POST /api/v1/flutter/vendors
     * Create or update a vendor (pass `id` to update).
     */
    public function storeVendor(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:150',
            'status' => 'nullable|in:0,1',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'payment_due_date' => 'nullable|date',
            'payment_day' => 'nullable|string|max:20',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_terms' => 'nullable|string|max:150',
            'bank_name' => 'nullable|string|max:150',
            'account_title' => 'nullable|string|max:150',
            'account_number' => 'nullable|string|max:100',
            'bank_details' => 'nullable|string',
            'opening_balance' => $request->id ? 'nullable|numeric' : 'required|numeric',
        ]);

        $data = $request->only([
            'name',
            'category',
            'phone',
            'address',
            'payment_due_date',
            'payment_day',
            'payment_terms',
            'bank_name',
            'account_title',
            'account_number',
            'bank_details',
        ]);
        $data['credit_limit'] = $request->filled('credit_limit') ? (float) $request->credit_limit : 0;
        $data['status'] = $request->has('status') ? (int) $request->status : 1;

        if ($request->id) {
            $vendor = Vendor::findOrFail($request->id);
            $oldOpening = (float) ($vendor->opening_balance ?? 0);
            $newOpening = $request->filled('opening_balance') ? (float) $request->opening_balance : $oldOpening;
            $data['opening_balance'] = $newOpening;
            $vendor->update($data);

            if (abs($newOpening - $oldOpening) > 0.0001) {
                $diff = $newOpening - $oldOpening;
                $ledger = VendorLedger::where('vendor_id', $vendor->id)->first();
                if ($ledger) {
                    $ledger->opening_balance += $diff;
                    $ledger->closing_balance += $diff;
                    $ledger->save();
                } else {
                    VendorLedger::create([
                        'vendor_id' => $vendor->id,
                        'admin_or_user_id' => Auth::id() ?? 1,
                        'opening_balance' => $newOpening,
                        'previous_balance' => 0,
                        'closing_balance' => $newOpening,
                    ]);
                }
            }

            $message = 'Vendor updated successfully.';
        } else {
            $opening = (float) ($request->opening_balance ?? 0);
            $data['opening_balance'] = $opening;
            $vendor = Vendor::create($data);

            VendorLedger::create([
                'vendor_id' => $vendor->id,
                'admin_or_user_id' => Auth::id() ?? 1,
                'opening_balance' => $opening,
                'previous_balance' => 0,
                'closing_balance' => $opening,
            ]);

            $message = 'Vendor created successfully.';
        }

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $vendor->fresh(),
        ]);
    }

    /**
     * POST /api/v1/flutter/vendors/{id}/toggle-status
     */
    public function toggleStatus($id)
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->status = ((int) ($vendor->status ?? 1) === 1) ? 0 : 1;
        $vendor->save();

        return response()->json([
            'status' => true,
            'message' => 'Vendor status updated.',
            'data' => $vendor,
        ]);
    }

    /**
     * DELETE /api/v1/flutter/vendors/{id}
     */
    public function deleteVendor($id)
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->delete();

        return response()->json([
            'status' => true,
            'message' => 'Vendor deleted successfully.',
        ]);
    }

    /**
     * GET /api/v1/flutter/vendors/{id}/balance
     */
    public function balance($id)
    {
        $vendor = Vendor::findOrFail($id);
        $balance = app(BalanceService::class)->getVendorBalance($vendor->id);

        return response()->json([
            'status' => true,
            'vendor_id' => $vendor->id,
            'vendor_name' => $vendor->name,
            'balance' => $balance,
        ]);
    }

    /**
     * GET /api/v1/flutter/vendors/{id}/ledger
     */
    public function ledger($id)
    {
        $vendor = Vendor::findOrFail($id);
        $balance = app(BalanceService::class)->getVendorBalance($vendor->id);
        $entries = VendorLedger::where('vendor_id', $vendor->id)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'status' => true,
            'vendor' => $vendor,
            'live_balance' => $balance,
            'entries' => $entries,
        ]);
    }
}
