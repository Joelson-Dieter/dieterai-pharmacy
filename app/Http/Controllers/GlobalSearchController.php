<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\PatientCustomer;
use App\Models\Prescription;
use App\Models\PosSale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    /**
     * Search pharmacy records available to the authenticated user.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $term = trim($validated['q']);
        $user = $request->user();

        $results = [];

        /*
        |--------------------------------------------------------------------------
        | Medicines
        |--------------------------------------------------------------------------
        */

        if ($user->can('medicines.view')) {
            $medicines = Medicine::query()
                ->search($term)
                ->orderBy('name')
                ->limit(5)
                ->get([
                    'id',
                    'medicine_code',
                    'name',
                    'generic_name',
                    'brand_name',
                    'strength',
                    'is_active',
                ]);

            foreach ($medicines as $medicine) {
                $results[] = [
                    'type' => 'Medicine',
                    'title' => $medicine->name,
                    'subtitle' => trim(implode(' · ', array_filter([
                        $medicine->medicine_code,
                        $medicine->strength,
                        $medicine->brand_name,
                    ]))),
                    'status' => $medicine->is_active ? 'Active' : 'Inactive',
                    'url' => route('medicines.show', $medicine->id),
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Patients and Customers
        |--------------------------------------------------------------------------
        */

        if ($user->can('patients-customers.view')) {
            $people = PatientCustomer::query()
                ->search($term)
                ->orderBy('first_name')
                ->limit(5)
                ->get([
                    'id',
                    'code',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'phone',
                    'is_patient',
                    'is_customer',
                    'is_active',
                ]);

            foreach ($people as $person) {
                $classifications = [];

                if ($person->is_patient) {
                    $classifications[] = 'Patient';
                }

                if ($person->is_customer) {
                    $classifications[] = 'Customer';
                }

                $results[] = [
                    'type' => implode(' / ', $classifications) ?: 'Contact',
                    'title' => $person->full_name,
                    'subtitle' => trim(implode(' · ', array_filter([
                        $person->code,
                        $person->phone,
                    ]))),
                    'status' => $person->is_active ? 'Active' : 'Inactive',
                    'url' => route(
                        'patients-customers.show',
                        $person->id
                    ),
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Prescriptions
        |--------------------------------------------------------------------------
        */

        if ($user->can('prescriptions.view')) {
            $prescriptions = Prescription::query()
                ->with('patientCustomer:id,first_name,middle_name,last_name')
                ->where(function ($query) use ($term) {
                    $query->where(
                        'prescription_number',
                        'like',
                        "%{$term}%"
                    )->orWhereHas('patientCustomer', function ($patientQuery) use ($term) {
                        $patientQuery->where(function ($nameQuery) use ($term) {
                            $nameQuery->where('first_name', 'like', "%{$term}%")
                                ->orWhere('middle_name', 'like', "%{$term}%")
                                ->orWhere('last_name', 'like', "%{$term}%");
                        });
                    });
                })
                ->latest('id')
                ->limit(5)
                ->get([
                    'id',
                    'prescription_number',
                    'patient_customer_id',
                    'status',
                    'prescription_date',
                ]);

            foreach ($prescriptions as $prescription) {
                $results[] = [
                    'type' => 'Prescription',
                    'title' => $prescription->prescription_number,
                    'subtitle' => $prescription->patientCustomer?->full_name
                        ?? 'Patient not available',
                    'status' => ucfirst(str_replace(
                        '_',
                        ' ',
                        $prescription->status
                    )),
                    'url' => route(
                        'prescriptions.show',
                        $prescription->id
                    ),
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | POS Sales
        |--------------------------------------------------------------------------
        */

        if ($user->can('pos.sales.view')) {
            $sales = PosSale::query()
                ->with('customer:id,first_name,middle_name,last_name,phone')
                ->search($term)
                ->latest('id')
                ->limit(5)
                ->get([
                    'id',
                    'sale_number',
                    'customer_id',
                    'sale_status',
                    'total_amount',
                    'sold_at',
                ]);

            foreach ($sales as $sale) {
                $results[] = [
                    'type' => 'Sale',
                    'title' => $sale->sale_number,
                    'subtitle' => $sale->customer?->full_name
                        ?? 'Walk-in customer',
                    'status' => ucfirst($sale->sale_status),
                    'url' => route('pos.sales.show', $sale->id),
                ];
            }
        }

        return response()->json([
            'results' => $results,
            'count' => count($results),
        ]);
    }
}
