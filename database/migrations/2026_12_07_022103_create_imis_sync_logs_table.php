<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imis_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('sync_type'); // profile_import, employment_status, address_change, vacancy_sync
            $table->unsignedBigInteger('user_id')->nullable(); // for profile/employment syncs
            $table->unsignedBigInteger('vacancy_id')->nullable(); // for vacancy syncs
            $table->string('status'); // success, failed, skipped
            $table->json('details')->nullable(); // sync summary, changes, errors
            $table->string('triggered_by')->nullable(); // 'scheduled', 'manual', 'webhook', 'signin'
            $table->string('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['sync_type', 'created_at']);
            $table->index(['user_id', 'sync_type']);
            $table->index(['vacancy_id', 'sync_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imis_sync_logs');
    }
};
