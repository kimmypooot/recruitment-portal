<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Vacancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The number an application carries: CODE-ITEM-MM-YYYY-NNNN, e.g.
 * ADA6-83-11-2026-0001.
 *
 *  - CODE and ITEM: copied from the vacancy's plantilla item ("ADA6-83-2005"
 *    => ADA6 and 83), so two vacancies for the same position in the same month
 *    still differ. A plantilla item written any other way, or none, falls back
 *    to the position title's initials plus the item as typed (V{vacancy id} if
 *    there is none).
 *  - MM-YYYY: the month the vacancy was published, so every applicant to one
 *    vacancy shares it.
 *  - NNNN: the applicant number, counted per prefix and never reused (a
 *    withdrawn or deleted application keeps its number). Because the count is
 *    per full prefix, the number is unique even if two prefixes ever coincide.
 */
class ApplicationNumber
{
    /** Words left out of the position initials. */
    private const SKIPPED_WORDS = ['of', 'and', 'the', 'for', 'in', 'to', 'a', 'an'];

    /**
     * Issues the next number for this vacancy. Call inside the database
     * transaction that creates the application, so the number is only used if
     * the application is saved.
     */
    public function next(Vacancy $vacancy): string
    {
        $prefix = $this->prefix($vacancy);

        DB::table('application_number_counters')->insertOrIgnore([
            'prefix' => $prefix, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $counter = DB::table('application_number_counters')->where('prefix', $prefix)->lockForUpdate()->first();
        $number = $counter->last_number + 1;

        DB::table('application_number_counters')->where('id', $counter->id)
            ->update(['last_number' => $number, 'updated_at' => now()]);

        return sprintf('%s-%04d', $prefix, $number);
    }

    public function prefix(Vacancy $vacancy): string
    {
        $month = ($vacancy->published_at ?? $vacancy->created_at ?? now());

        return sprintf('%s-%s-%s', $this->itemCode($vacancy), $month->format('m'), $month->format('Y'));
    }

    public function positionCode(string $title): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', trim($title), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $level = '';

        // A trailing level ("II", "IV", "3") stays whole instead of being cut to its first letter.
        if ($words !== [] && preg_match('/^(?:[IVX]+|\d+)$/i', end($words))) {
            $level = strtoupper(array_pop($words));
        }

        $initials = collect($words)
            ->reject(fn ($word) => in_array(strtolower($word), self::SKIPPED_WORDS, true))
            ->map(fn ($word) => strtoupper($word[0]))
            ->implode('');

        return ($initials.$level) ?: 'POS';
    }

    /** The CODE-ITEM part. */
    private function itemCode(Vacancy $vacancy): string
    {
        $plantilla = trim((string) $vacancy->plantilla_no);

        // "ADA6-83-2005" => ADA6-83.
        if (preg_match('/^([A-Za-z0-9]+)-(\d+)-\d{4}$/', $plantilla, $match)) {
            return strtoupper($match[1]).'-'.$match[2];
        }

        $item = Str::of($plantilla)->upper()->replaceMatches('/[^A-Z0-9]+/', '')->limit(12, '')->value();

        return $this->positionCode($vacancy->position_title).'-'.($item ?: 'V'.$vacancy->id);
    }
}
