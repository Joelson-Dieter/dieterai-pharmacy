<?php

namespace App\Http\Controllers;

use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MedicineController extends Controller
{
    /**
     * Display the medicine register.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $medicines = Medicine::query()
            ->with(['category', 'manufacturer'])
            ->search($search)
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('medicine_category_id', $request->category);
            })
            ->when($request->filled('manufacturer'), function ($query) use ($request) {
                $query->where('manufacturer_id', $request->manufacturer);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where(
                    'is_active',
                    $request->status === 'active'
                );
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalMedicines = Medicine::count();

        $activeMedicines = Medicine::where('is_active', true)->count();

        $inactiveMedicines = Medicine::where('is_active', false)->count();

        $categories = MedicineCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        $manufacturers = Manufacturer::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('medicines.index', compact(
            'medicines',
            'search',
            'totalMedicines',
            'activeMedicines',
            'inactiveMedicines',
            'categories',
            'manufacturers'
        ));
    }

    /**
     * Show the medicine registration form.
     */
    public function create()
    {
        $categories = MedicineCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        $manufacturers = Manufacturer::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('medicines.create', compact(
            'categories',
            'manufacturers'
        ));
    }

    /**
     * Store a new medicine.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules());

        DB::transaction(function () use ($validated) {

            /*
             * Generate a short temporary code that fits the
             * medicine_code database column.
             */
            $temporaryCode = 'T' . strtoupper(bin2hex(random_bytes(4)));

            $medicine = Medicine::create(array_merge($validated, [
                'medicine_code' => $temporaryCode,
                'is_active' => true,
            ]));

            /*
             * Replace the temporary code with the permanent
             * sequential medicine code.
             */
            $medicine->update([
                'medicine_code' => 'MED-' . str_pad(
                    $medicine->id,
                    6,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);
        });

        return redirect()
            ->route('medicines.index')
            ->with('success', 'Medicine registered successfully.');
    }

    /**
     * Display an individual medicine.
     */
    public function show(Medicine $medicine)
    {
        $medicine->load(['category', 'manufacturer']);

        return view('medicines.show', compact('medicine'));
    }

    /**
     * Show the medicine editing form.
     */
    public function edit(Medicine $medicine)
    {
        $categories = MedicineCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        $manufacturers = Manufacturer::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('medicines.edit', compact(
            'medicine',
            'categories',
            'manufacturers'
        ));
    }

    /**
     * Update an existing medicine.
     */
    public function update(Request $request, Medicine $medicine)
{
    $validated = $request->validate(
        $this->validationRules($medicine)
    );

    // Always save checkbox values, including unchecked values.
    $validated['prescription_required'] = $request->boolean('prescription_required');
    $validated['is_controlled'] = $request->boolean('is_controlled');

    $medicine->update($validated);

    return redirect()
        ->route('medicines.index')
        ->with('success', 'Medicine information updated successfully.');
}

    /**
     * Activate or deactivate a medicine.
     */
    public function toggleStatus(Medicine $medicine)
    {
        $medicine->update([
            'is_active' => ! $medicine->is_active,
        ]);

        return back()->with(
            'success',
            $medicine->is_active
                ? 'Medicine activated successfully.'
                : 'Medicine deactivated successfully.'
        );
    }

    /**
     * Validation rules shared by registration and editing.
     */
    private function validationRules(?Medicine $medicine = null): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Identification
            |--------------------------------------------------------------------------
            */

            'name' => [
                'required',
                'string',
                'max:200',
            ],

            'generic_name' => [
                'nullable',
                'string',
                'max:200',
            ],

            'brand_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('medicines', 'barcode')
                    ->ignore($medicine?->id),
            ],

            /*
            |--------------------------------------------------------------------------
            | Classification
            |--------------------------------------------------------------------------
            */

            'medicine_category_id' => [
                'nullable',
                'integer',
                'exists:medicine_categories,id',
            ],

            'manufacturer_id' => [
                'nullable',
                'integer',
                'exists:manufacturers,id',
            ],

            /*
            |--------------------------------------------------------------------------
            | Formulation
            |--------------------------------------------------------------------------
            */

            'dosage_form' => [
                'required',
                'string',
                'max:100',
            ],

            'strength' => [
                'nullable',
                'string',
                'max:100',
            ],

            'active_ingredients' => [
                'nullable',
                'string',
            ],

            'composition' => [
                'nullable',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Packaging and Units
            |--------------------------------------------------------------------------
            */

            'base_unit' => [
                'required',
                'string',
                'max:50',
            ],

            'pack_type' => [
                'nullable',
                'string',
                'max:100',
            ],

            'pack_description' => [
                'nullable',
                'string',
                'max:150',
            ],

            'units_per_pack' => [
                'required',
                'integer',
                'min:1',
            ],

            'allow_individual_sale' => [
                'sometimes',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Clinical and Regulatory
            |--------------------------------------------------------------------------
            */

            'prescription_required' => [
                'sometimes',
                'boolean',
            ],

            'is_controlled' => [
                'sometimes',
                'boolean',
            ],

            'storage_instructions' => [
                'nullable',
                'string',
                'max:255',
            ],

            'usage_instructions' => [
                'nullable',
                'string',
            ],

            'warnings' => [
                'nullable',
                'string',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Standard Pricing
            |--------------------------------------------------------------------------
            */

            'standard_purchase_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'standard_selling_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'minimum_selling_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'lte:standard_selling_price',
            ],

            /*
            |--------------------------------------------------------------------------
            | Reordering
            |--------------------------------------------------------------------------
            */

            'reorder_level' => [
                'required',
                'integer',
                'min:0',
            ],

            'preferred_reorder_quantity' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }
}
