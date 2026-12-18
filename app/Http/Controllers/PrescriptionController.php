<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\PatientCustomer;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Prescription::query()
            ->with(['patientCustomer', 'creator'])
            ->withCount('items');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('prescription_number', 'like', "%{$search}%")
                    ->orWhere('prescriber_name', 'like', "%{$search}%")
                    ->orWhereHas('patientCustomer', function ($patientQuery) use ($search) {
                        $patientQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('middle_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('prescription_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('prescription_date', '<=', $request->date_to);
        }

        $prescriptions = $query
            ->latest('prescription_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totalPrescriptions = Prescription::count();
        $pendingPrescriptions = Prescription::where('status', 'pending_review')->count();
        $approvedPrescriptions = Prescription::where('status', 'approved')->count();

        return view('prescriptions.index', compact(
            'prescriptions',
            'totalPrescriptions',
            'pendingPrescriptions',
            'approvedPrescriptions'
        ));
    }

    public function create()
    {
        $patients = PatientCustomer::query()
            ->where('is_patient', true)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('prescriptions.create', compact('patients', 'medicines'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePrescription($request);

        $attachmentPath = null;
        $attachmentOriginalName = null;

        if ($request->hasFile('attachment')) {
            $attachment = $request->file('attachment');
            $attachmentPath = $attachment->store('prescriptions', 'private');
            $attachmentOriginalName = $attachment->getClientOriginalName();
        }

        try {
            $prescription = DB::transaction(function () use (
                $validated,
                $request,
                $attachmentPath,
                $attachmentOriginalName
            ) {
                $prescription = Prescription::create([
                    'prescription_number' => 'TEMP-' . strtoupper(bin2hex(random_bytes(5))),
                    'patient_customer_id' => $validated['patient_customer_id'],
                    'prescription_date' => $validated['prescription_date'],
                    'valid_until' => $validated['valid_until'] ?? null,
                    'prescriber_name' => $validated['prescriber_name'],
                    'prescriber_registration_number' => $validated['prescriber_registration_number'] ?? null,
                    'prescriber_phone' => $validated['prescriber_phone'] ?? null,
                    'prescriber_facility' => $validated['prescriber_facility'] ?? null,
                    'prescription_type' => $validated['prescription_type'],
                    'priority' => $validated['priority'],
                    'status' => 'pending_review',
                    'diagnosis' => $validated['diagnosis'] ?? null,
                    'clinical_notes' => $validated['clinical_notes'] ?? null,
                    'attachment_path' => $attachmentPath,
                    'attachment_original_name' => $attachmentOriginalName,
                    'created_by' => $request->user()->id,
                    'updated_by' => $request->user()->id,
                ]);

                $prescription->update([
                    'prescription_number' => 'RX-' . str_pad(
                        (string) $prescription->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    ),
                ]);

                foreach ($validated['items'] as $index => $item) {
                    $prescription->items()->create([
                        'medicine_id' => $item['medicine_id'],
                        'dosage' => $item['dosage'],
                        'frequency' => $item['frequency'],
                        'route' => $item['route'] ?? null,
                        'duration_days' => $item['duration_days'] ?? null,
                        'quantity' => $item['quantity'],
                        'quantity_unit' => $item['quantity_unit'] ?? null,
                        'instructions' => $item['instructions'] ?? null,
                        'refills_allowed' => $item['refills_allowed'] ?? 0,
                        'sort_order' => $index,
                    ]);
                }

                return $prescription;
            });
        } catch (\Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('private')->delete($attachmentPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('prescriptions.show', $prescription)
            ->with('success', 'Prescription registered successfully.');
    }

    public function show(Prescription $prescription)
    {
        $prescription->load([
            'patientCustomer',
            'items.medicine',
            'reviewer',
            'creator',
            'updater',
        ]);

        return view('prescriptions.show', compact('prescription'));
    }

    public function edit(Prescription $prescription)
    {
        if (!$prescription->isPendingReview()) {
            return redirect()
                ->route('prescriptions.show', $prescription)
                ->with('error', 'Only prescriptions pending review can be edited.');
        }

        $prescription->load('items');

        $patients = PatientCustomer::query()
            ->where('is_patient', true)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('prescriptions.edit', compact(
            'prescription',
            'patients',
            'medicines'
        ));
    }

    public function update(Request $request, Prescription $prescription)
    {
        if (!$prescription->isPendingReview()) {
            return redirect()
                ->route('prescriptions.show', $prescription)
                ->with('error', 'Only prescriptions pending review can be edited.');
        }

        $validated = $this->validatePrescription($request);

        $newAttachmentPath = null;
        $newAttachmentOriginalName = null;

        if ($request->hasFile('attachment')) {
            $attachment = $request->file('attachment');
            $newAttachmentPath = $attachment->store('prescriptions', 'private');
            $newAttachmentOriginalName = $attachment->getClientOriginalName();
        }

        $oldAttachmentPath = $prescription->attachment_path;

        try {
            DB::transaction(function () use (
                $prescription,
                $validated,
                $request,
                $newAttachmentPath,
                $newAttachmentOriginalName
            ) {
                $prescription->update([
                    'patient_customer_id' => $validated['patient_customer_id'],
                    'prescription_date' => $validated['prescription_date'],
                    'valid_until' => $validated['valid_until'] ?? null,
                    'prescriber_name' => $validated['prescriber_name'],
                    'prescriber_registration_number' => $validated['prescriber_registration_number'] ?? null,
                    'prescriber_phone' => $validated['prescriber_phone'] ?? null,
                    'prescriber_facility' => $validated['prescriber_facility'] ?? null,
                    'prescription_type' => $validated['prescription_type'],
                    'priority' => $validated['priority'],
                    'diagnosis' => $validated['diagnosis'] ?? null,
                    'clinical_notes' => $validated['clinical_notes'] ?? null,
                    'updated_by' => $request->user()->id,
                    'attachment_path' => $newAttachmentPath ?: $prescription->attachment_path,
                    'attachment_original_name' => $newAttachmentOriginalName ?: $prescription->attachment_original_name,
                ]);

                $prescription->items()->delete();

                foreach ($validated['items'] as $index => $item) {
                    $prescription->items()->create([
                        'medicine_id' => $item['medicine_id'],
                        'dosage' => $item['dosage'],
                        'frequency' => $item['frequency'],
                        'route' => $item['route'] ?? null,
                        'duration_days' => $item['duration_days'] ?? null,
                        'quantity' => $item['quantity'],
                        'quantity_unit' => $item['quantity_unit'] ?? null,
                        'instructions' => $item['instructions'] ?? null,
                        'refills_allowed' => $item['refills_allowed'] ?? 0,
                        'sort_order' => $index,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            if ($newAttachmentPath) {
                Storage::disk('private')->delete($newAttachmentPath);
            }

            throw $exception;
        }

        if ($newAttachmentPath && $oldAttachmentPath) {
            Storage::disk('private')->delete($oldAttachmentPath);
        }

        return redirect()
            ->route('prescriptions.show', $prescription)
            ->with('success', 'Prescription updated successfully.');
    }

    public function approve(Request $request, Prescription $prescription)
    {
        if (!$prescription->canBeReviewed()) {
            return back()->with('error', 'This prescription is no longer awaiting review.');
        }

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $prescription->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $validated['review_notes'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Prescription approved successfully.');
    }

    public function reject(Request $request, Prescription $prescription)
    {
        if (!$prescription->canBeReviewed()) {
            return back()->with('error', 'This prescription is no longer awaiting review.');
        }

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:5000'],
        ]);

        $prescription->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $validated['review_notes'],
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Prescription rejected.');
    }

    public function cancel(Request $request, Prescription $prescription)
    {
        if (in_array($prescription->status, ['cancelled', 'rejected'], true)) {
            return back()->with('error', 'This prescription cannot be cancelled.');
        }

        $prescription->update([
            'status' => 'cancelled',
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Prescription cancelled successfully.');
    }

    private function validatePrescription(Request $request): array
    {
        $validated = $request->validate([
            'patient_customer_id' => [
                'required',
                'integer',
                Rule::exists('patients_customers', 'id')
                    ->where('is_patient', true)
                    ->where('is_active', true),
            ],

            'prescription_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:prescription_date'],

            'prescriber_name' => ['required', 'string', 'max:150'],
            'prescriber_registration_number' => ['nullable', 'string', 'max:100'],
            'prescriber_phone' => ['nullable', 'string', 'max:30'],
            'prescriber_facility' => ['nullable', 'string', 'max:150'],

            'prescription_type' => [
                'required',
                Rule::in(['standard', 'repeat', 'emergency', 'controlled']),
            ],

            'priority' => [
                'required',
                Rule::in(['low', 'normal', 'high', 'urgent']),
            ],

            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'clinical_notes' => ['nullable', 'string', 'max:5000'],

            'attachment' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],

            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => [
                'required',
                'integer',
                Rule::exists('medicines', 'id')->where('is_active', true),
            ],
            'items.*.dosage' => ['required', 'string', 'max:100'],
            'items.*.frequency' => ['required', 'string', 'max:100'],
            'items.*.route' => ['nullable', 'string', 'max:50'],
            'items.*.duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.quantity_unit' => ['nullable', 'string', 'max:50'],
            'items.*.instructions' => ['nullable', 'string', 'max:2000'],
            'items.*.refills_allowed' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        return $validated;
    }
}
