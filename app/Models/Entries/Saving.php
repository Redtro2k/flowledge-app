<?php

namespace App\Models\Entries;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['owner_id', 'name', 'target_amount', 'current_amount', 'start_date', 'end_date', 'description', 'status', 'images'])]
class Saving extends Model
{
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'target_amount' => 'decimal:2',
        'current_amount' => 'decimal:2',
        'images' => 'array',
    ];

    /**
     * Get the owner of this savings goal
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'owner_id');
    }

    /**
     * Get all users associated with this savings goal (owner + contributors)
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\User::class, 'savings_users')
                    ->withPivot('role')
                    ->withTimestamps();
    }

    /**
     * Get only the contributors (excluding owner)
     */
    public function contributors(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\User::class, 'savings_users')
                    ->wherePivot('role', 'contributor')
                    ->withPivot('role')
                    ->withTimestamps();
    }

    public function transactions(): MorphMany
    {
        return $this->morphMany(\App\Models\Transactions::class, 'transactionable');
    }

    public function getProgressPercentageAttribute(): float
    {
        if ((float) $this->target_amount <= 0) {
            return 0.0;
        }

        return min(100.0, round(((float) $this->current_amount / (float) $this->target_amount) * 100, 2));
    }

    /**
     * Check if the savings goal is completed
     */
    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if the savings goal is active
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if the savings goal is overdue
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'active' && $this->end_date < now();
    }
}
