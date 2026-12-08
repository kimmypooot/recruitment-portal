<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('constitutional_eligibility_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained('applicant_profiles')->restrictOnDelete();
            $table->foreignId('vacancy_id')->constrained('vacancies')->restrictOnDelete();
            $table->enum('check_type', [
                'merit_fitness',                           // Art. IX-B Sec. 2(2)
                'competitive_examination',                 // Art. IX-B Sec. 2(2)
                'political_neutrality',                    // Art. IX-B Sec. 2(4)
                'losing_candidate',                        // Art. IX-B Sec. 6
                'elective_official',                       // Art. IX-B Sec. 7
                'appointive_official_running',             // Art. IX-B Sec. 7
                'government_employee_partisan_activity',   // Art. IX-B Sec. 2(4)
                'one_year_ban_after_election',             // Art. IX-B Sec. 6
            ]);
            $table->enum('result', ['clear', 'flagged', 'requires_legal_review', 'exception']);
            $table->text('details')->nullable();
            $table->json('evidence')->nullable(); // Election records, certificates, etc.
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['applicant_id', 'vacancy_id', 'check_type'], 'const_elig_val_app_vac_check_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('constitutional_eligibility_validations');
    }
};