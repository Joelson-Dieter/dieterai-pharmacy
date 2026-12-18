<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use App\Models\Medicine;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $expiryLimit = $today->copy()->addDays(90);

        /*
        |--------------------------------------------------------------------------
        | Main Inventory Statistics
        |--------------------------------------------------------------------------
        */

        $totalMedicines = Medicine::where('is_active', true)->count();

        $totalBatches = InventoryBatch::where('status', 'active')->count();

        $expiredBatches = InventoryBatch::whereDate('expiry_date', '<', $today)
            ->where('available_quantity', '>', 0)
            ->count();

        $expiringSoonBatches = InventoryBatch::where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $expiryLimit)
            ->where('available_quantity', '>', 0)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Available Stock and Stock Valuation
        |--------------------------------------------------------------------------
        |
        | Inventory valuation uses the actual purchase price stored against
        | each inventory batch, not the medicine's standard purchase price.
        |
        */

        $usableStockQuery = InventoryBatch::query()
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', $today);

        $totalStockUnits = (clone $usableStockQuery)
            ->sum('available_quantity');

        $totalStockValue = (clone $usableStockQuery)
    ->sum(\Illuminate\Support\Facades\DB::raw(
        'available_quantity * purchase_price'
    ));

        /*
        |--------------------------------------------------------------------------
        | Stock Totals Per Medicine
        |--------------------------------------------------------------------------
        */

        $stockTotals = DB::table('inventory_batches')
            ->select(
                'medicine_id',
                DB::raw('SUM(available_quantity) AS available_stock')
            )
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->groupBy('medicine_id');

        /*
        |--------------------------------------------------------------------------
        | Low Stock Medicines
        |--------------------------------------------------------------------------
        |
        | The medicine register uses medicine_code, not code.
        |
        */

        $lowStockQuery = Medicine::query()
            ->leftJoinSub($stockTotals, 'stock_totals', function ($join) {
                $join->on('medicines.id', '=', 'stock_totals.medicine_id');
            })
            ->where('medicines.is_active', true)
            ->whereNotNull('medicines.reorder_level')
            ->whereRaw(
                'COALESCE(stock_totals.available_stock, 0) <= medicines.reorder_level'
            );

        $lowStockMedicines = (clone $lowStockQuery)
            ->select([
                'medicines.id',
                'medicines.medicine_code',
                'medicines.name',
                'medicines.generic_name',
                'medicines.reorder_level',
                DB::raw(
                    'COALESCE(stock_totals.available_stock, 0) AS available_stock'
                ),
            ])
            ->orderByRaw(
                'COALESCE(stock_totals.available_stock, 0) ASC'
            )
            ->limit(10)
            ->get();

        $lowStockCount = (clone $lowStockQuery)->count();

        /*
        |--------------------------------------------------------------------------
        | Expired Batch List
        |--------------------------------------------------------------------------
        */

        $expiredBatchList = InventoryBatch::with([
                'medicine',
                'supplier',
            ])
            ->whereDate('expiry_date', '<', $today)
            ->where('available_quantity', '>', 0)
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Expiring Soon Batch List
        |--------------------------------------------------------------------------
        */

        $expiringBatchList = InventoryBatch::with([
                'medicine',
                'supplier',
            ])
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $expiryLimit)
            ->where('available_quantity', '>', 0)
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Recent Stock Movements
        |--------------------------------------------------------------------------
        */

        $recentMovements = StockMovement::with([
                'medicine',
                'inventoryBatch',
                'performer',
            ])
            ->latest('movement_date')
            ->latest('id')
            ->limit(10)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Recent Confirmed Stock Receipts
        |--------------------------------------------------------------------------
        */

        $recentReceipts = StockReceipt::with([
                'supplier',
                'receiver',
            ])
            ->where('status', 'confirmed')
            ->latest('received_at')
            ->latest('id')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Today's Stock Activity
        |--------------------------------------------------------------------------
        */

        $todayStockIn = StockMovement::whereDate('movement_date', $today)
            ->sum('quantity_in');

        $todayStockOut = StockMovement::whereDate('movement_date', $today)
            ->sum('quantity_out');

        /*
        |--------------------------------------------------------------------------
        | Dashboard View
        |--------------------------------------------------------------------------
        */

        return view('inventory.index', compact(
            'today',
            'totalMedicines',
            'totalBatches',
            'expiredBatches',
            'expiringSoonBatches',
            'totalStockUnits',
            'totalStockValue',
            'lowStockMedicines',
            'lowStockCount',
            'expiredBatchList',
            'expiringBatchList',
            'recentMovements',
            'recentReceipts',
            'todayStockIn',
            'todayStockOut'
        ));
    }
}
