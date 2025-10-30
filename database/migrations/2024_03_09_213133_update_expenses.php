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
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('debitable_id');
            $table->dropColumn('debitable_type');

            $table->unsignedBigInteger('debtor_user_id');
            $table->foreign('debtor_user_id')
                ->references('id')
                ->on('users');

            $table->unsignedBigInteger('debtor_group_id');
            $table->foreign('debtor_group_id')
                ->references('id')
                ->on('groups')
                ->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('debitable_id');
            $table->string('debitable_type'); // user, group
            $table->dropColumn('debtor_user_id');
            $table->dropColumn('debtor_group_id');
        });
    }
};
