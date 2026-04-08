<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $holders = DB::table('holders')
            ->select('id', 'user_id', 'name', 'initial_balance', 'created_at', 'updated_at')
            ->where('initial_balance', '!=', 0)
            ->get();

        foreach ($holders as $holder) {
            DB::table('transactions')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $holder->user_id,
                'amount' => $holder->initial_balance,
                'type' => 'credit',
                'transactionable_type' => 'App\\Models\\Account\\Holder',
                'transactionable_id' => $holder->id,
                'group_id' => null,
                'category' => 'opening-balance',
                'description' => "Opening balance migrated from holder {$holder->name}",
                'holder_payment_id' => $holder->id,
                'balance_after' => $holder->initial_balance,
                'created_at' => $holder->created_at,
                'updated_at' => $holder->updated_at,
            ]);
        }

        Schema::table('holders', function (Blueprint $table) {
            $table->dropColumn('initial_balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('holders', function (Blueprint $table) {
            $table->decimal('initial_balance', 15, 2)->default(0.00)->after('is_active');
        });
    }
};
