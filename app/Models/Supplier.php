<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'trading_name',
        'supplier_type',

        'registration_number',
        'kra_pin',
        'is_vat_registered',
        'vat_number',

        'contact_person',
        'contact_designation',
        'email',
        'phone',
        'alternative_phone',
        'website',

        'country',
        'county',
        'town',
        'physical_address',
        'postal_address',
        'postal_code',

        'payment_terms_days',
        'credit_limit',
        'currency',
        'preferred_payment_method',

        'bank_name',
        'bank_branch',
        'bank_account_name',
        'bank_account_number',

        'mpesa_paybill',
        'mpesa_account_reference',
        'mpesa_till_number',

        'description',
        'internal_notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_vat_registered' => 'boolean',
            'is_active' => 'boolean',
            'payment_terms_days' => 'integer',
            'credit_limit' => 'decimal:2',
        ];
    }

    /**
     * Contacts belonging to this supplier.
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(SupplierContact::class);
    }

    /**
     * Get the primary supplier contact.
     */
    public function primaryContact()
    {
        return $this->hasOne(SupplierContact::class)
            ->where('is_primary', true);
    }

    /**
     * Scope active suppliers.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope inactive suppliers.
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Search suppliers by common identifying details.
     */
    public function scopeSearch($query, ?string $search)
    {
        if (blank($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('trading_name', 'like', "%{$search}%")
                ->orWhere('kra_pin', 'like', "%{$search}%")
                ->orWhere('registration_number', 'like', "%{$search}%")
                ->orWhere('contact_person', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('county', 'like', "%{$search}%")
                ->orWhere('town', 'like', "%{$search}%");
        });
    }
}
