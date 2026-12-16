<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vacancy extends Model
{
    use HasFactory, SoftDeletes;

    // Keep in sync with resources/js/constants/officesOfAssignment.js
    public const CSC_FIELD_OFFICES = [
        'CSC Field Office - Leyte (Tacloban)',
        'CSC Field Office - Leyte (Palo)',
        'CSC Field Office - Southern Leyte',
        'CSC Field Office - Biliran',
        'CSC Satellite Office - Western Leyte',
        'CSC Field Office - Samar',
        'CSC Field Office - Eastern Samar',
        'CSC Field Office - Northern Samar',
    ];

    public const REGIONAL_SUPPORT_UNITS = [
        'Office of the Regional Director (ORD)',
        'Human Resource Division (HRD)',
        'Management Resource Division (MSD)',
        'Public Assistance and Liaison Division (PALD)',
        'Policies and Systems Evaluation Division (PSED)',
        'Examination Services Division (ESD)',
        'Legal Services Division (LSD)',
    ];

    public const EMPLOYMENT_TYPES = ['plantilla', 'contract_of_service'];

    /** IMIS organizational unit code => the place of assignment used here. */
    public const IMIS_OFFICES = [
        'ORD' => 'Office of the Regional Director (ORD)',
        'HRD' => 'Human Resource Division (HRD)',
        'MSD' => 'Management Resource Division (MSD)',
        'PALD' => 'Public Assistance and Liaison Division (PALD)',
        'PSED' => 'Policies and Systems Evaluation Division (PSED)',
        'ESD' => 'Examination Services Division (ESD)',
        'LSD' => 'Legal Services Division (LSD)',
        'LFO-I' => 'CSC Field Office - Leyte (Tacloban)',
        'LFO-II' => 'CSC Field Office - Leyte (Palo)',
        'SLFO' => 'CSC Field Office - Southern Leyte',
        'BFO' => 'CSC Field Office - Biliran',
        'WLSO' => 'CSC Satellite Office - Western Leyte',
        'SFO' => 'CSC Field Office - Samar',
        'ESFO' => 'CSC Field Office - Eastern Samar',
        'NSFO' => 'CSC Field Office - Northern Samar',
    ];

    /** Fields IMIS owns on a vacancy opened from one of its plantilla items. */
    public const IMIS_OWNED = ['position_title', 'plantilla_no', 'salary_grade', 'monthly_salary', 'place_of_assignment'];

    /**
     * Whether the CSC Central Office, not this office, fills the position
     * (Director II, III, IV): such a vacancy is never opened here.
     */
    public static function isCentralOfficePosition(?string $title): bool
    {
        $title = trim((string) preg_replace('/\s+/', ' ', (string) $title));

        foreach ((array) config('vacancies.central_office_positions', []) as $excluded) {
            if ($title !== '' && preg_match('/^'.preg_quote((string) $excluded, '/').'\b/i', $title) === 1) {
                return true;
            }
        }

        return false;
    }

    public function isLinkedToImis(): bool
    {
        return $this->imis_plantilla_item_id !== null;
    }

    public static function placesOfAssignment(): array
    {
        return [...self::CSC_FIELD_OFFICES, ...self::REGIONAL_SUPPORT_UNITS];
    }

    protected $fillable = [
        'position_title',
        'plantilla_no',
        'imis_plantilla_item_id',
        'employment_type',
        'salary_grade',
        'monthly_salary',
        'position_level',
        'is_anticipated_vacancy',
        'place_of_assignment',
        'education_req',
        'experience_req',
        'training_req',
        'eligibility_req',
        'status',
        'posted_by',
        'published_at',
        'deadline_at',
    ];

    protected $casts = [
        'salary_grade' => 'integer',
        'monthly_salary' => 'decimal:2',
        'is_anticipated_vacancy' => 'boolean',
        'published_at' => 'datetime',
        'deadline_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────────────────

    // The HR user who created this vacancy
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    // All applications submitted for this vacancy
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    // Final deliberation results for this vacancy
    public function deliberationResults(): HasMany
    {
        return $this->hasMany(DeliberationResult::class);
    }

    public function competencies(): HasMany
    {
        return $this->hasMany(VacancyCompetency::class)->with('competency');
    }

    /**
     * Check if the vacancy can accept applications.
     * Must be published and deadline not passed.
     */
    public function canAcceptApplications(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        if ($this->deadline_at && $this->deadline_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Get the number of days since publication.
     */
    public function getDaysSincePublication(): ?int
    {
        if (! $this->published_at) {
            return null;
        }

        return $this->published_at->diffInDays(now());
    }

    // ── Query Scopes (reusable filters) ───────────────────────────────────

    // Vacancy::published()->get()
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    // Vacancy::open()->get()  — published AND deadline not yet passed
    public function scopeOpen($query)
    {
        return $query->where('status', 'published')
            ->where('deadline_at', '>=', now());
    }
}
