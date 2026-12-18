<?php

namespace App\Http\Controllers;

use App\Models\PatientCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientCustomerController extends Controller
{
    /**
     * Display the patient and customer register.
     */
    public function index(Request $request)
    {
        $query = PatientCustomer::query();

        // Search
        $query->search($request->input('search'));

        // Filter by record type
        if ($request->input('type') === 'patient') {
            $query->patients();
        } elseif ($request->input('type') === 'customer') {
            $query->customers();
        }

        // Filter by status
        if ($request->input('status') === 'active') {
            $query->active();
        } elseif ($request->input('status') === 'inactive') {
            $query->inactive();
        }

        $records = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statistics = [
            'total' => PatientCustomer::count(),
            'patients' => PatientCustomer::patients()->count(),
            'customers' => PatientCustomer::customers()->count(),
            'active' => PatientCustomer::active()->count(),
            'inactive' => PatientCustomer::inactive()->count(),
        ];

        return view('patients-customers.index', compact(
            'records',
            'statistics'
        ));
    }

    /**
     * Show the registration form.
     */
    public function create()
    {
        return view('patients-customers.create');
    }

    /**
     * Register a new patient/customer.
     */
    public function store(Request $request)
    {
        $data = $this->validateRecord($request);

        $this->validateClassification($data);

        $record = DB::transaction(function () use ($data, $request) {
            $data['code'] = 'TMP-' . Str::upper(Str::random(10));

            $data['is_patient'] = $request->boolean('is_patient');
            $data['is_customer'] = $request->boolean('is_customer');
            $data['allow_credit'] = $request->boolean('allow_credit');
            $data['is_active'] = true;

            $record = PatientCustomer::create($data);

            $record->update([
                'code' => 'PC-' . str_pad(
                    $record->id,
                    6,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);

            return $record;
        });

        return redirect()
            ->route('patients-customers.show', $record)
            ->with('success', 'Patient/customer registered successfully.');
    }

    /**
     * Display a patient/customer profile.
     */
    public function show(PatientCustomer $patients_customer)
    {
        return view('patients-customers.show', [
            'record' => $patients_customer,
        ]);
    }

    /**
     * Show the edit form.
     */
    public function edit(PatientCustomer $patients_customer)
    {
        return view('patients-customers.edit', [
            'record' => $patients_customer,
        ]);
    }

    /**
     * Update patient/customer information.
     */
    public function update(
        Request $request,
        PatientCustomer $patients_customer
    ) {
        $data = $this->validateRecord($request);

        $this->validateClassification($data);

        $data['is_patient'] = $request->boolean('is_patient');
        $data['is_customer'] = $request->boolean('is_customer');
        $data['allow_credit'] = $request->boolean('allow_credit');

        $patients_customer->update($data);

        return redirect()
            ->route('patients-customers.show', $patients_customer)
            ->with('success', 'Patient/customer information updated successfully.');
    }

    /**
     * Activate or deactivate a patient/customer record.
     */
    public function toggleStatus(PatientCustomer $patients_customer)
    {
        $patients_customer->update([
            'is_active' => ! $patients_customer->is_active,
        ]);

        $message = $patients_customer->is_active
            ? 'Record activated successfully.'
            : 'Record deactivated successfully.';

        return redirect()
            ->back()
            ->with('success', $message);
    }

    /**
     * Validate registration and update information.
     */
    private function validateRecord(Request $request): array
    {
        return $request->validate([
            // Names
            'first_name' => [
                'required',
                'string',
                'max:100',
            ],
            'middle_name' => [
                'nullable',
                'string',
                'max:100',
            ],
            'last_name' => [
                'required',
                'string',
                'max:100',
            ],

            // Classification
            'is_patient' => [
                'nullable',
                'boolean',
            ],
            'is_customer' => [
                'nullable',
                'boolean',
            ],

            // Personal details
            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],
            'gender' => [
                'nullable',
                'in:male,female,other,prefer_not_to_say',
            ],
            'national_id' => [
                'nullable',
                'string',
                'max:50',
            ],
            'passport_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            // Contact
            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],
            'alternative_phone' => [
                'nullable',
                'string',
                'max:30',
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            // Address
            'country' => [
                'required',
                'string',
                'max:100',
            ],
            'county' => [
                'nullable',
                'string',
                'max:100',
            ],
            'town' => [
                'nullable',
                'string',
                'max:100',
            ],
            'physical_address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            // Medical information
            'allergies' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'medical_notes' => [
                'nullable',
                'string',
                'max:10000',
            ],

            // Emergency contact
            'emergency_contact_name' => [
                'nullable',
                'string',
                'max:150',
            ],
            'emergency_contact_relationship' => [
                'nullable',
                'string',
                'max:100',
            ],
            'emergency_contact_phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            // Insurance and SHA
            'insurance_provider' => [
                'nullable',
                'string',
                'max:150',
            ],
            'insurance_policy_number' => [
                'nullable',
                'string',
                'max:100',
            ],
            'sha_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            // Customer account
            'allow_credit' => [
                'nullable',
                'boolean',
            ],
            'credit_limit' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999999.99',
            ],
            'payment_terms_days' => [
                'required',
                'integer',
                'min:0',
                'max:3650',
            ],

            // Additional information
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'internal_notes' => [
                'nullable',
                'string',
                'max:10000',
            ],
        ]);
    }

    /**
     * Ensure every record has at least one classification.
     */
    private function validateClassification(array $data): void
    {
        if (
            empty($data['is_patient']) &&
            empty($data['is_customer'])
        ) {
            throw ValidationException::withMessages([
                'is_patient' => 'Select whether this record is a patient, a customer, or both.',
            ]);
        }
    }
}
