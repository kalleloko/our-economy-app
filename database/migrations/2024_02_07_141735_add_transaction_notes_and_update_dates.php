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
            $table->text('notes')->nullable()->after('text');
            $table->datetime('accounting_date')->change()->after('value_date');
            $table->datetime('value_date')->change();
            $table->datetime('purchase_date')->change()->after('accounting_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('notes');
            $table->date('accounting_date')->change();
            $table->date('value_date')->change();
            $table->date('purchase_date')->change();
        });
    }
};
