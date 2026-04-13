<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('counterparty_name');
            $table->enum('direction', ['borrowed', 'lent']);
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->date('start_date');
            $table->date('due_date')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->enum('status', ['draft', 'active', 'paid', 'cancelled'])->default('draft');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
