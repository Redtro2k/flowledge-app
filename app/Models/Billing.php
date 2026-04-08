<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['user_id', 'name', 'description', 'is_recurring', 'billing_cycle', 'status', 'next_due_date', 'last_paid_at'])]
class Billing extends Model
{
    use HasFactory, SoftDeletes;

    protected $casts = [
        'is_recurring' => 'boolean',
        'next_due_date' => 'date',
        'last_paid_at' => 'datetime',
    ];

    /**
     * Get the user that owns the billing record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subscriptions associated with the billing record.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
