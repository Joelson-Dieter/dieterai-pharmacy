<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::with([
            'medicine',
            'inventoryBatch',
            'performer',
            'stockReceipt',
            'dispensing',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('movement_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_type', 'like', "%{$search}%")
                    ->orWhere('reference_id', 'like', "%{$search}%")
                    ->orWhereHas('medicine', function ($medicineQuery) use ($search) {
                        $medicineQuery->where('medicine_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('generic_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('inventoryBatch', function ($batchQuery) use ($search) {
                        $batchQuery->where('batch_code', 'like', "%{$search}%")
                            ->orWhere('batch_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('performer', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Movement Type
        |--------------------------------------------------------------------------
        */

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }

        /*
        |--------------------------------------------------------------------------
        | Stock Direction
        |--------------------------------------------------------------------------
        */

        if ($request->direction === 'in') {
            $query->where('quantity_in', '>', 0);
        } elseif ($request->direction === 'out') {
            $query->where('quantity_out', '>', 0);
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
        | Batch Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('inventory_batch_id')) {
            $query->where('inventory_batch_id', $request->inventory_batch_id);
        }

        /*
        |--------------------------------------------------------------------------
        | Date Filters
        |--------------------------------------------------------------------------
        */

        if ($request->filled('date_from')) {
            $query->whereDate('movement_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('movement_date', '<=', $request->date_to);
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard Statistics
        |--------------------------------------------------------------------------
        */

        $totalMovements = StockMovement::count();

        $totalStockIn = StockMovement::sum('quantity_in');

        $totalStockOut = StockMovement::sum('quantity_out');

        $todayMovements = StockMovement::whereDate(
            'movement_date',
            Carbon::today()
        )->count();

        /*
        |--------------------------------------------------------------------------
        | Available Movement Types
        |--------------------------------------------------------------------------
        */

        $movementTypes = StockMovement::query()
            ->whereNotNull('movement_type')
            ->distinct()
            ->orderBy('movement_type')
            ->pluck('movement_type');

        /*
        |--------------------------------------------------------------------------
        | Movement Listing
        |--------------------------------------------------------------------------
        */

        $movements = $query
            ->latest('movement_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory-movements.index', compact(
            'movements',
            'totalMovements',
            'totalStockIn',
            'totalStockOut',
            'todayMovements',
            'movementTypes'
        ));
    }

    public function show(StockMovement $stockMovement)
    {
        $stockMovement->load([
            'medicine',
            'inventoryBatch',
            'performer',
            'creator',
            'stockReceipt',
            'stockReceiptItem',
            'dispensing',
            'dispensingItem',
        ]);

        return view('inventory-movements.show', compact(
            'stockMovement'
        ));
    }
}
