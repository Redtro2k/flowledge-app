<?php

namespace App\Models;

use App\Models\Account\Holder;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'user_id',
    'amount',
    'type',
    'transactionable_type',
    'transactionable_id',
    'group_id',
    'category',
    'description',
    'holder_payment_id',
    'balance_after',
])]
class Transactions extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'transactions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function holderPayment(): BelongsTo
    {
        return $this->belongsTo(Holder::class, 'holder_payment_id');
    }

    public function transactionable(): MorphTo
    {
        return $this->morphTo();
    }
}
