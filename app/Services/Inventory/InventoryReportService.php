<?php

namespace App\Services\Inventory;

use App\Models\InventoryBatch;
use App\Models\Medicine;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InventoryReportService
{
    /**
     * Generate the detailed inventory report.
     *
     * Current stock figures are independent of the movement date filters.
     * Date filters apply to stock movement analysis only.
     */
    public function generate(array $filters = []): array
    {
        $today = now()->toDateString();

        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;

        /*
        |--------------------------------------------------------------------------
        | Stock aggregated by medicine
        |--------------------------------------------------------------------------
        */

$stockByMedicine = DB::table('inventory_batches')
    ->where('status', 'active')
    ->whereDate('expiry_date', '>=', $today)
    ->select('medicine_id')
            ->selectRaw('SUM(available_quantity) as available_stock')
            ->selectRaw('SUM(reserved_quantity) as reserved_stock')
            ->selectRaw(
                'SUM(available_quantity + reserved_quantity) as physical_stock'
            )
            ->groupBy('medicine_id');

        $medicineStockQuery = Medicine::query()
            ->leftJoinSub(
                $stockByMedicine,
                'batch_stock',
                'batch_stock.medicine_id',
                '=',
                'medicines.id'
            )
            ->with(['category', 'manufacturer'])
            ->select('medicines.*')
            ->selectRaw(
                'COALESCE(batch_stock.available_stock, 0) as available_stock'
            )
            ->selectRaw(
                'COALESCE(batch_stock.reserved_stock, 0) as reserved_stock'
            )
            ->selectRaw(
                'COALESCE(batch_stock.physical_stock, 0) as physical_stock'
            );

        /*
        |--------------------------------------------------------------------------
        | Low-stock and out-of-stock medicines
        |--------------------------------------------------------------------------
        */

        $lowStockQuery = (clone $medicineStockQuery)
            ->where('medicines.is_active', true)
            ->where('medicines.reorder_level', '>', 0)
            ->whereRaw('COALESCE(batch_stock.available_stock, 0) > 0')
            ->whereRaw(
                'COALESCE(batch_stock.available_stock, 0) <= medicines.reorder_level'
            )
            ->orderBy('batch_stock.available_stock');

        $outOfStockQuery = (clone $medicineStockQuery)
            ->where('medicines.is_active', true)
            ->whereRaw('COALESCE(batch_stock.available_stock, 0) <= 0')
            ->orderBy('medicines.name');

        /*
        |--------------------------------------------------------------------------
        | Batch stock calculations
        |--------------------------------------------------------------------------
        */

        $batchTotals = DB::table('inventory_batches')
            ->selectRaw('COUNT(*) as total_batches')
            ->selectRaw('SUM(available_quantity) as available_units')
            ->selectRaw('SUM(reserved_quantity) as reserved_units')
            ->selectRaw(
                'SUM(available_quantity + reserved_quantity) as physical_units'
            )
            ->selectRaw(
                'SUM(available_quantity * purchase_price) as purchase_value'
            )
            ->selectRaw(
                'SUM(available_quantity * selling_price) as potential_sales_value'
            )
            ->selectRaw(
                'SUM(reserved_quantity * purchase_price) as reserved_purchase_value'
            )
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Usable stock
        |--------------------------------------------------------------------------
        */

        $usableStock = DB::table('inventory_batches')
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', $today)
            ->selectRaw('SUM(available_quantity) as units')
            ->selectRaw(
                'SUM(available_quantity * purchase_price) as purchase_value'
            )
            ->selectRaw(
                'SUM(available_quantity * selling_price) as selling_value'
            )
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Expired stock
        |--------------------------------------------------------------------------
        */

        $expiredStock = DB::table('inventory_batches')
            ->whereDate('expiry_date', '<', $today)
            ->selectRaw('COUNT(*) as batch_count')
            ->selectRaw('SUM(available_quantity) as units')
            ->selectRaw(
                'SUM(available_quantity * purchase_price) as purchase_value'
            )
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Expiring stock
        |--------------------------------------------------------------------------
        */

        $expirySummary = [];

        foreach ([30, 60, 90, 180] as $days) {
            $expiryDate = now()->addDays($days)->toDateString();

            $expirySummary[$days] = DB::table('inventory_batches')
                ->where('status', 'active')
                ->whereDate('expiry_date', '>=', $today)
                ->whereDate('expiry_date', '<=', $expiryDate)
                ->selectRaw('COUNT(*) as batch_count')
                ->selectRaw('SUM(available_quantity) as units')
                ->selectRaw(
                    'SUM(available_quantity * purchase_price) as purchase_value'
                )
                ->first();
        }

        /*
        |--------------------------------------------------------------------------
        | Inventory summary
        |--------------------------------------------------------------------------
        */

        $summary = [
            'total_medicines' => Medicine::count(),

            'active_medicines' => Medicine::where(
                'is_active',
                true
            )->count(),

            'inactive_medicines' => Medicine::where(
                'is_active',
                false
            )->count(),

            'total_batches' => (int) ($batchTotals->total_batches ?? 0),

            'available_units' => (float) (
                $batchTotals->available_units ?? 0
            ),

            'reserved_units' => (float) (
                $batchTotals->reserved_units ?? 0
            ),

            'physical_units' => (float) (
                $batchTotals->physical_units ?? 0
            ),

            'usable_units' => (float) (
                $usableStock->units ?? 0
            ),

            'purchase_value' => (float) (
                $batchTotals->purchase_value ?? 0
            ),

            'potential_sales_value' => (float) (
                $batchTotals->potential_sales_value ?? 0
            ),

            'reserved_purchase_value' => (float) (
                $batchTotals->reserved_purchase_value ?? 0
            ),

            'usable_purchase_value' => (float) (
                $usableStock->purchase_value ?? 0
            ),

            'usable_sales_value' => (float) (
                $usableStock->selling_value ?? 0
            ),

            'expired_batches' => (int) (
                $expiredStock->batch_count ?? 0
            ),

            'expired_units' => (float) (
                $expiredStock->units ?? 0
            ),

            'expired_purchase_value' => (float) (
                $expiredStock->purchase_value ?? 0
            ),

            'low_stock_medicines' => (clone $lowStockQuery)->count(
                'medicines.id'
            ),

            'out_of_stock_medicines' => (clone $outOfStockQuery)->count(
                'medicines.id'
            ),
        ];

        /*
        |--------------------------------------------------------------------------
        | Stock movement analysis
        |--------------------------------------------------------------------------
        */

        $movementQuery = StockMovement::query()
            ->with([
                'medicine',
                'inventoryBatch',
                'performer',
            ]);

        if ($startDate) {
            $movementQuery->whereDate(
                'movement_date',
                '>=',
                $startDate
            );
        }

        if ($endDate) {
            $movementQuery->whereDate(
                'movement_date',
                '<=',
                $endDate
            );
        }

        if (!empty($filters['medicine_id'])) {
            $movementQuery->where(
                'medicine_id',
                $filters['medicine_id']
            );
        }

        $movementSummary = (clone $movementQuery)
            ->reorder()
            ->select('movement_type')
            ->selectRaw('COUNT(*) as movement_count')
            ->selectRaw('SUM(quantity_in) as total_quantity_in')
            ->selectRaw('SUM(quantity_out) as total_quantity_out')
            ->selectRaw(
                'SUM(quantity_in - quantity_out) as net_quantity'
            )
            ->selectRaw('SUM(total_cost) as total_movement_cost')
            ->groupBy('movement_type')
            ->orderBy('movement_type')
            ->get();

        $movementTotals = (clone $movementQuery)
            ->reorder()
            ->selectRaw('COUNT(*) as movement_count')
            ->selectRaw('SUM(quantity_in) as total_quantity_in')
            ->selectRaw('SUM(quantity_out) as total_quantity_out')
            ->selectRaw(
                'SUM(quantity_in - quantity_out) as net_quantity'
            )
            ->selectRaw('SUM(total_cost) as total_movement_cost')
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Batch register with filters
        |--------------------------------------------------------------------------
        */

        $batchQuery = InventoryBatch::query()
            ->with([
                'medicine.category',
                'medicine.manufacturer',
                'supplier',
            ]);

        if (!empty($filters['category_id'])) {
            $batchQuery->whereHas('medicine', function (Builder $query) use ($filters) {
                $query->where(
                    'medicine_category_id',
                    $filters['category_id']
                );
            });
        }

        if (!empty($filters['manufacturer_id'])) {
            $batchQuery->whereHas('medicine', function (Builder $query) use ($filters) {
                $query->where(
                    'manufacturer_id',
                    $filters['manufacturer_id']
                );
            });
        }

        if (!empty($filters['supplier_id'])) {
            $batchQuery->where(
                'supplier_id',
                $filters['supplier_id']
            );
        }

        if (!empty($filters['medicine_id'])) {
            $batchQuery->where(
                'medicine_id',
                $filters['medicine_id']
            );
        }

        if (!empty($filters['batch_status'])) {
            $batchQuery->where(
                'status',
                $filters['batch_status']
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $batchQuery->where(function (Builder $query) use ($search) {
                $query->where('batch_code', 'like', "%{$search}%")
                    ->orWhere('batch_number', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhereHas('medicine', function (Builder $medicineQuery) use ($search) {
                        $medicineQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('medicine_code', 'like', "%{$search}%")
                            ->orWhere('generic_name', 'like', "%{$search}%")
                            ->orWhere('brand_name', 'like', "%{$search}%");
                    });
            });
        }

        if (($filters['expiry_status'] ?? null) === 'expired') {
            $batchQuery->whereDate('expiry_date', '<', $today);
        } elseif (($filters['expiry_status'] ?? null) === 'expiring') {
            $batchQuery->whereDate('expiry_date', '>=', $today)
                ->whereDate(
                    'expiry_date',
                    '<=',
                    now()->addDays(90)->toDateString()
                );
        } elseif (($filters['expiry_status'] ?? null) === 'good') {
            $batchQuery->whereDate(
                'expiry_date',
                '>',
                now()->addDays(90)->toDateString()
            );
        }

        $batchQuery->orderBy('expiry_date')
            ->orderBy('medicine_id');

        /*
        |--------------------------------------------------------------------------
        | Medicine stock register
        |--------------------------------------------------------------------------
        */

        $medicineRegisterQuery = clone $medicineStockQuery;

        if (!empty($filters['category_id'])) {
            $medicineRegisterQuery->where(
                'medicines.medicine_category_id',
                $filters['category_id']
            );
        }

        if (!empty($filters['manufacturer_id'])) {
            $medicineRegisterQuery->where(
                'medicines.manufacturer_id',
                $filters['manufacturer_id']
            );
        }

        if (!empty($filters['medicine_id'])) {
            $medicineRegisterQuery->where(
                'medicines.id',
                $filters['medicine_id']
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $medicineRegisterQuery->where(function (Builder $query) use ($search) {
                $query->where('medicines.name', 'like', "%{$search}%")
                    ->orWhere('medicines.medicine_code', 'like', "%{$search}%")
                    ->orWhere('medicines.generic_name', 'like', "%{$search}%")
                    ->orWhere('medicines.brand_name', 'like', "%{$search}%")
                    ->orWhere('medicines.barcode', 'like', "%{$search}%");
            });
        }

        $medicineRegisterQuery->orderBy('medicines.name');

        /*
        |--------------------------------------------------------------------------
        | Return report data
        |--------------------------------------------------------------------------
        */

        return [
            'summary' => $summary,

            'expiry_summary' => $expirySummary,

            'expired_stock' => $expiredStock,

            'movement_totals' => [
                'movement_count' => (int) (
                    $movementTotals->movement_count ?? 0
                ),
                'total_quantity_in' => (float) (
                    $movementTotals->total_quantity_in ?? 0
                ),
                'total_quantity_out' => (float) (
                    $movementTotals->total_quantity_out ?? 0
                ),
                'net_quantity' => (float) (
                    $movementTotals->net_quantity ?? 0
                ),
                'total_movement_cost' => (float) (
                    $movementTotals->total_movement_cost ?? 0
                ),
            ],

            'movement_summary' => $movementSummary,

            'movement_query' => $movementQuery
                ->orderByDesc('movement_date')
                ->orderByDesc('id'),

            'batch_query' => $batchQuery,

            'medicine_register_query' => $medicineRegisterQuery,

            'low_stock_query' => $lowStockQuery,

            'out_of_stock_query' => $outOfStockQuery,

            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'category_id' => $filters['category_id'] ?? null,
                'manufacturer_id' => $filters['manufacturer_id'] ?? null,
                'supplier_id' => $filters['supplier_id'] ?? null,
                'medicine_id' => $filters['medicine_id'] ?? null,
                'search' => $filters['search'] ?? null,
                'batch_status' => $filters['batch_status'] ?? null,
                'expiry_status' => $filters['expiry_status'] ?? null,
            ],
        ];
    }
}
