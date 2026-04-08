<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

return new class extends Migration 
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            
            // Basic Info
            $table->string('name');
            $table->longText('description')->nullable();
            
            // Scheduling
            $table->boolean('is_recurring')->default(false);
            $table->string('billing_cycle')->default('monthly'); // e.g. weekly, monthly, yearly
            
            // Status and Tracking
            $table->string('status')->default('active'); // e.g. active, past_due, paid, cancelled
            $table->date('next_due_date')->nullable();
            $table->datetime('last_paid_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes(); // Preserve records if deleted
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billings');
    }
};
