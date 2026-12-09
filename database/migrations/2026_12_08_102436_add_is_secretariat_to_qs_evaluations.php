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
        Schema::table('qs_evaluations', function (Blueprint $table) {
            $table->boolean('is_secretariat')->default(false)->after('evaluator_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('qs_evaluations', function (Blueprint $table) {
            $table->dropColumn('is_secretariat');
        });
    }
};