<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientCustomer extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'patients_customers';

    protected $fillable = [
        'code',

        // Names
        'first_name',
        'middle_name',
        'last_name',

        // Classification
        'is_patient',
        'is_customer',

        // Personal details
        'date_of_birth',
        'gender',
        'national_id',
        'passport_number',

        // Contact
        'phone',
        'alternative_phone',
        'email',

        // Address
        'country',
        'county',
        'town',
        'physical_address',

        // Medical information
        'allergies',
        'medical_notes',

        // Emergency contact
        'emergency_contact_name',
        'emergency_contact_relationship',
        'emergency_contact_phone',

        // Insurance and SHA
        'insurance_provider',
        'insurance_policy_number',
        'sha_number',

        // Customer account
        'allow_credit',
        'credit_limit',
        'payment_terms_days',

        // Additional information
        'description',
        'internal_notes',

        // Status
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_patient' => 'boolean',
            'is_customer' => 'boolean',
            'allow_credit' => 'boolean',
            'is_active' => 'boolean',
            'credit_limit' => 'decimal:2',
            'payment_terms_days' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Name Helpers
    |--------------------------------------------------------------------------
    */

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function posSales(): HasMany
    {
        return $this->hasMany(PosSale::class, 'customer_id');
    }

    public function accountPayments(): HasMany
    {
        return $this->hasMany(
            CustomerAccountPayment::class,
            'customer_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Classification Helpers
    |--------------------------------------------------------------------------
    */

    public function scopePatients($query)
    {
        return $query->where('is_patient', true);
    }

    public function scopeCustomers($query)
    {
        return $query->where('is_customer', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */

    public function scopeSearch($query, ?string $search)
    {
        if (blank($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('code', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('middle_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('national_id', 'like', "%{$search}%")
                ->orWhere('passport_number', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('sha_number', 'like', "%{$search}%");
        });
    }
}
