<?php

namespace App\Http\Controllers;

use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Supplier;
use App\Services\Inventory\InventoryReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryReportController extends Controller
{
    public function __construct(
        protected InventoryReportService $inventoryReportService
    ) {
    }

    /**
     * Display the detailed inventory report.
     */
    public function index(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Validate report filters
        |--------------------------------------------------------------------------
        */

        $filters = $request->validate([
            'start_date' => [
                'nullable',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'category_id' => [
                'nullable',
                'integer',
                'exists:medicine_categories,id',
            ],

            'manufacturer_id' => [
                'nullable',
                'integer',
                'exists:manufacturers,id',
            ],

            'supplier_id' => [
                'nullable',
                'integer',
                'exists:suppliers,id',
            ],

            'medicine_id' => [
                'nullable',
                'integer',
                'exists:medicines,id',
            ],

            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'batch_status' => [
                'nullable',
                'string',
                'max:50',
            ],

            'expiry_status' => [
                'nullable',
                'string',
                'max:50',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Generate report
        |--------------------------------------------------------------------------
        */

        $report = $this->inventoryReportService->generate($filters);

        /*
        |--------------------------------------------------------------------------
        | Paginated report sections
        |--------------------------------------------------------------------------
        |
        | Each section has its own pagination parameter so navigating one
        | section does not reset the page of another section.
        |
        */

        $batches = $report['batch_query']
            ->paginate(25, ['*'], 'batches_page')
            ->withQueryString();

        $medicines = $report['medicine_register_query']
            ->paginate(25, ['*'], 'medicines_page')
            ->withQueryString();

        $movements = $report['movement_query']
            ->paginate(25, ['*'], 'movements_page')
            ->withQueryString();

        $lowStockMedicines = $report['low_stock_query']
            ->paginate(25, ['*'], 'low_stock_page')
            ->withQueryString();

        $outOfStockMedicines = $report['out_of_stock_query']
            ->paginate(25, ['*'], 'out_of_stock_page')
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Filter dropdown options
        |--------------------------------------------------------------------------
        */

        $categories = MedicineCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'code',
            ]);

        $manufacturers = Manufacturer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'name',
            ]);

        $suppliers = Supplier::query()
            ->orderBy('name')
            ->get([
                'id',
                'name',
            ]);

        $medicineOptions = Medicine::query()
            ->orderBy('name')
            ->get([
                'id',
                'medicine_code',
                'name',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Return report view
        |--------------------------------------------------------------------------
        */

        return view('reports.inventory.index', [
            'report' => $report,
            'filters' => $report['filters'],

            // Paginated report sections
            'batches' => $batches,
            'medicines' => $medicines,
            'movements' => $movements,
            'lowStockMedicines' => $lowStockMedicines,
            'outOfStockMedicines' => $outOfStockMedicines,

            // Filter dropdown options
            'categories' => $categories,
            'manufacturers' => $manufacturers,
            'suppliers' => $suppliers,
            'medicineOptions' => $medicineOptions,
        ]);
    }
}
