<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InventoryBatchController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $expiryLimit = $today->copy()->addDays(90);

        $query = InventoryBatch::with([
            'medicine',
            'supplier',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('batch_code', 'like', "%{$search}%")
                    ->orWhere('batch_number', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhereHas('medicine', function ($medicineQuery) use ($search) {
                        $medicineQuery->where('medicine_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('generic_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Status Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('status')) {
            switch ($request->status) {
                case 'active':
                    $query->where('status', 'active')
                        ->whereDate('expiry_date', '>=', $today)
                        ->where('available_quantity', '>', 0);
                    break;

                case 'expired':
                    $query->whereDate('expiry_date', '<', $today)
                        ->where('available_quantity', '>', 0);
                    break;

                case 'expiring':
                    $query->where('status', 'active')
                        ->whereDate('expiry_date', '>=', $today)
                        ->whereDate('expiry_date', '<=', $expiryLimit)
                        ->where('available_quantity', '>', 0);
                    break;

                case 'depleted':
                    $query->where('available_quantity', '<=', 0);
                    break;

                case 'inactive':
                    $query->where('status', '!=', 'active');
                    break;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Medicine Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->medicine_id);
        }

        /*
        |--------------------------------------------------------------------------
        | Supplier Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        /*
        |--------------------------------------------------------------------------
        | Expiry Date Filters
        |--------------------------------------------------------------------------
        */

        if ($request->filled('expiry_from')) {
            $query->whereDate('expiry_date', '>=', $request->expiry_from);
        }

        if ($request->filled('expiry_to')) {
            $query->whereDate('expiry_date', '<=', $request->expiry_to);
        }

        /*
        |--------------------------------------------------------------------------
        | Batch Statistics
        |--------------------------------------------------------------------------
        */

        $totalBatches = InventoryBatch::count();

        $activeBatches = InventoryBatch::where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->where('available_quantity', '>', 0)
            ->count();

        $expiredBatches = InventoryBatch::whereDate('expiry_date', '<', $today)
            ->where('available_quantity', '>', 0)
            ->count();

        $expiringBatches = InventoryBatch::where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $expiryLimit)
            ->where('available_quantity', '>', 0)
            ->count();

        $depletedBatches = InventoryBatch::where('available_quantity', '<=', 0)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Batch Listing
        |--------------------------------------------------------------------------
        */

        $batches = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory-batches.index', compact(
            'batches',
            'totalBatches',
            'activeBatches',
            'expiredBatches',
            'expiringBatches',
            'depletedBatches'
        ));
    }

    public function show(InventoryBatch $inventoryBatch)
    {
        $inventoryBatch->load([
            'medicine',
            'supplier',
            'creator',
            'updater',
            'movements' => function ($query) {
                $query->with('performer')
                    ->latest('movement_date')
                    ->latest('id');
            },
            'receiptItems.stockReceipt',
            'adjustmentItems.stockAdjustment',
            'dispensingItems.dispensing',
        ]);

        return view('inventory-batches.show', compact('inventoryBatch'));
    }
}
