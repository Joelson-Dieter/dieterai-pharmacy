<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Medicine extends Model
{
    use HasFactory;

    protected $fillable = [
        // Identification
        'medicine_code',
        'name',
        'generic_name',
        'brand_name',
        'barcode',

        // Classification
        'medicine_category_id',
        'manufacturer_id',

        // Formulation
        'dosage_form',
        'strength',
        'active_ingredients',
        'composition',

        // Packaging and units
        'base_unit',
        'pack_type',
        'pack_description',
        'units_per_pack',
        'allow_individual_sale',

        // Clinical and regulatory
        'prescription_required',
        'is_controlled',
        'storage_instructions',
        'usage_instructions',
        'warnings',
        'description',

        // Standard pricing
        'standard_purchase_price',
        'standard_selling_price',
        'minimum_selling_price',

        // Reordering
        'reorder_level',
        'preferred_reorder_quantity',

        // Status
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'units_per_pack' => 'integer',
            'allow_individual_sale' => 'boolean',

            'prescription_required' => 'boolean',
            'is_controlled' => 'boolean',

            'standard_purchase_price' => 'decimal:2',
            'standard_selling_price' => 'decimal:2',
            'minimum_selling_price' => 'decimal:2',

            'reorder_level' => 'integer',
            'preferred_reorder_quantity' => 'integer',

            'is_active' => 'boolean',
        ];
    }

    /**
     * Medicine category.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            MedicineCategory::class,
            'medicine_category_id'
        );
    }

    /**
     * Medicine manufacturer.
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    /**
     * Scope for active medicines.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for searching medicine records.
     */
    public function scopeSearch($query, ?string $search)
    {
        if (blank($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('medicine_code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('generic_name', 'like', "%{$search}%")
                ->orWhere('brand_name', 'like', "%{$search}%")
                ->orWhere('barcode', 'like', "%{$search}%")
                ->orWhere('strength', 'like', "%{$search}%");
        });
    }
}
