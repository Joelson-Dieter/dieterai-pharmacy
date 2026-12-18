<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prescription extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'prescription_number',
        'patient_customer_id',
        'prescription_date',
        'valid_until',
        'prescriber_name',
        'prescriber_registration_number',
        'prescriber_phone',
        'prescriber_facility',
        'prescription_type',
        'priority',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'diagnosis',
        'clinical_notes',
        'pharmacist_notes',
        'attachment_path',
        'attachment_original_name',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'prescription_date' => 'date',
            'valid_until' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function patientCustomer(): BelongsTo
    {
        return $this->belongsTo(
            PatientCustomer::class,
            'patient_customer_id'
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class)
            ->orderBy('sort_order');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePendingReview($query)
    {
        return $query->where('status', 'pending_review');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function scopeForPatient($query, int $patientCustomerId)
    {
        return $query->where('patient_customer_id', $patientCustomerId);
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    public function isPendingReview(): bool
    {
        return $this->status === 'pending_review';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null
            && $this->valid_until->isPast();
    }

    public function canBeReviewed(): bool
    {
        return $this->status === 'pending_review';
    }

    public function getTotalItemsAttribute(): int
    {
        return $this->items()->count();
    }
}
