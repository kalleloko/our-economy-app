<?php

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
        Schema::table('transactions', function (Blueprint $table) {
            $table->bigInteger('verification_nr');
            $table->dropColumn('transaction_date');
            $table->date('accounting_date');
            $table->unique(['verification_nr', 'account_id'], 'unique_verification');
            $table->string('text')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('verification_nr');
            $table->dropUnique('unique_verification');
            $table->date('transaction_date');
            $table->dropColumn('accounting_date');
            $table->string('text')->nullable(false)->change();
        });
    }
};
