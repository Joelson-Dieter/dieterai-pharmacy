<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    /**
     * Display the supplier register.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $type = $request->input('type');

        $query = Supplier::query()
            ->withCount('contacts')
            ->search($search);

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if (filled($type)) {
            $query->where('supplier_type', $type);
        }

        $suppliers = $query
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $statistics = [
            'total' => Supplier::count(),
            'active' => Supplier::where('is_active', true)->count(),
            'inactive' => Supplier::where('is_active', false)->count(),
        ];

        $supplierTypes = [
            'distributor' => 'Distributor',
            'manufacturer' => 'Manufacturer',
            'wholesaler' => 'Wholesaler',
            'retailer' => 'Retailer',
            'importer' => 'Importer',
            'other' => 'Other',
        ];

        return view('suppliers.index', compact(
            'suppliers',
            'statistics',
            'search',
            'status',
            'type',
            'supplierTypes'
        ));
    }

    /**
     * Show the supplier registration form.
     */
    public function create(): View
    {
        return view('suppliers.create');
    }

    /**
     * Store a newly registered supplier.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->validationRules());

        $validated['is_vat_registered'] = $request->boolean('is_vat_registered');
        $validated['is_active'] = $request->boolean('is_active', true);

        // Use a short temporary code to avoid exceeding the code column length.
        $validated['code'] = 'T' . strtoupper(bin2hex(random_bytes(4)));

        $supplier = Supplier::create($validated);

        // Generate the permanent supplier code after the database assigns an ID.
        $supplier->update([
            'code' => 'SUP-' . str_pad(
                (string) $supplier->id,
                6,
                '0',
                STR_PAD_LEFT
            ),
        ]);

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', 'Supplier registered successfully.');
    }

    /**
     * Display a supplier's profile.
     */
    public function show(Supplier $supplier): View
    {
        $supplier->load([
            'contacts' => fn ($query) => $query
                ->orderByDesc('is_primary')
                ->orderBy('name'),
        ]);

        $supplier->loadCount('contacts');

        return view('suppliers.show', compact('supplier'));
    }

    /**
     * Show the supplier editing form.
     */
    public function edit(Supplier $supplier): View
    {
        $supplier->load([
            'contacts' => fn ($query) => $query
                ->orderByDesc('is_primary')
                ->orderBy('name'),
        ]);

        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update an existing supplier.
     */
    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate(
            $this->validationRules($supplier)
        );

        $validated['is_vat_registered'] = $request->boolean('is_vat_registered');
        $validated['is_active'] = $request->boolean('is_active');

        // Supplier codes are system-generated and cannot be changed here.
        unset($validated['code']);

        $supplier->update($validated);

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', 'Supplier details updated successfully.');
    }

    /**
     * Activate or deactivate a supplier.
     */
    public function toggleStatus(Supplier $supplier): RedirectResponse
    {
        $supplier->update([
            'is_active' => ! $supplier->is_active,
        ]);

        $message = $supplier->is_active
            ? 'Supplier activated successfully.'
            : 'Supplier deactivated successfully.';

        return redirect()
            ->back()
            ->with('success', $message);
    }

    /**
     * Validation rules shared by supplier registration and updates.
     */
    private function validationRules(?Supplier $supplier = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],

            'supplier_type' => [
                'required',
                'string',
                Rule::in([
                    'distributor',
                    'manufacturer',
                    'wholesaler',
                    'retailer',
                    'importer',
                    'other',
                ]),
            ],

            'registration_number' => ['nullable', 'string', 'max:100'],
            'kra_pin' => ['nullable', 'string', 'max:30'],
            'is_vat_registered' => ['nullable', 'boolean'],
            'vat_number' => ['nullable', 'string', 'max:50'],

            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_designation' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alternative_phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],

            'country' => ['required', 'string', 'max:100'],
            'county' => ['nullable', 'string', 'max:100'],
            'town' => ['nullable', 'string', 'max:100'],
            'physical_address' => ['nullable', 'string'],
            'postal_address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],

            'payment_terms_days' => [
                'required',
                'integer',
                'min:0',
                'max:3650',
            ],

            'credit_limit' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999999.99',
            ],

            'currency' => ['required', 'string', 'size:3'],

            'preferred_payment_method' => [
                'nullable',
                'string',
                Rule::in([
                    'cash',
                    'bank_transfer',
                    'mpesa',
                    'cheque',
                    'credit',
                    'other',
                ]),
            ],

            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_branch' => ['nullable', 'string', 'max:150'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],

            'mpesa_paybill' => ['nullable', 'string', 'max:50'],
            'mpesa_account_reference' => ['nullable', 'string', 'max:100'],
            'mpesa_till_number' => ['nullable', 'string', 'max:50'],

            'description' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],

            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
