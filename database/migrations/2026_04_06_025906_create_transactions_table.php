<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Models\Account\Holder;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary()->comment('Primary UUID for each transaction');
            $table->foreignIdFor(User::class)->constrained()->index()->cascadeOnDelete()->comment('User who owns or originates this transaction');
            $table->decimal('amount', 15, 2)->comment('Monetary value of the transaction');
            $table->enum('type', ['credit', 'debit', 'e-wallet', 'cash'])->comment('Classification of the movement');
            $table->morphs('transactionable');
            $table->uuid('group_id')->nullable()->index()->comment('Optional grouping identifier for ledger batches');
            $table->string('category')->nullable()->comment('Business-defined category or tag');
            $table->text('description')->nullable()->comment('Free-form memo or explanation provided by user');
            $table->foreignIdFor(Holder::class, 'holder_payment_id')->nullable()->constrained()->cascadeOnDelete()->comment('Legacy holder reference for remittances');
            $table->decimal('balance_after', 15, 2)->nullable()->comment('Snapshot of the balance after the transaction');
            // $table->index(['transactionable_type', 'transactionable_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
