<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * An IMIS employee's PDS and the few 201-file documents an application
 * uses, read server-to-server (IMIS RecruitmentEmployeeController) with the same
 * bearer token as ImisPlantilla. Keyed by the IMIS user id the sign-in gave us.
 */
class ImisEmployeeRecords
{
    public function __construct(private readonly ImisPlantilla $imis) {}

    public function enabled(): bool
    {
        return $this->imis->enabled();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws RuntimeException when IMIS cannot be reached, refuses, or has no current employee record
     */
    public function pds(int $imisUserId): array
    {
        $response = $this->imis->request()->get("/api/v1/recruitment/employees/{$imisUserId}/pds");

        $this->ensure($response->status(), $response->successful() && is_array($response->json('data')));

        return $response->json('data');
    }

    /**
     * @return array<int, array<string, mixed>> newest first
     *
     * @throws RuntimeException
     */
    public function documents(int $imisUserId): array
    {
        $response = $this->imis->request()->get("/api/v1/recruitment/employees/{$imisUserId}/documents");

        $this->ensure($response->status(), $response->successful() && is_array($response->json('data')));

        return $response->json('data');
    }

    /**
     * Current employees (name, email, position), to pick a background investigator.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws RuntimeException
     */
    public function employees(): array
    {
        $response = $this->imis->request()->get('/api/v1/recruitment/employees');

        $this->ensure($response->status(), $response->successful() && is_array($response->json('data')));

        return $response->json('data');
    }

    /**
     * The staff who hold an Admin or HRMPSB role in this portal in IMIS.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws RuntimeException
     */
    public function staff(): array
    {
        $response = $this->imis->request()->get('/api/v1/recruitment/users');

        $this->ensure($response->status(), $response->successful() && is_array($response->json('data')));

        return $response->json('data');
    }

    /**
     * The person's IMIS photo (a public URL on the IMIS host), kept in
     * `google_avatar`, which both the header and the profile already show.
     * Only an http(s) URL that fits the column; IMIS is the only writer for
     * linked accounts, so there is no Google avatar to clobber.
     */
    public static function photoUrl(array $imis): ?string
    {
        $url = $imis['photo_url'] ?? null;

        return is_string($url) && strlen($url) <= 255 && preg_match('#^https?://#i', $url) ? $url : null;
    }

    /**
     * The HRMPSB committee members and today's office heads.
     *
     * @return array{members?: array<int, array<string, mixed>>, heads?: array<int, array<string, mixed>>}
     *
     * @throws RuntimeException
     */
    public function board(): array
    {
        $response = $this->imis->request()->get('/api/v1/recruitment/board');

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new RuntimeException("IMIS could not provide the HRMPSB board (HTTP {$response->status()}).");
        }

        return $response->json('data');
    }

    /**
     * The file's bytes.
     *
     * @throws RuntimeException
     */
    public function file(int $imisUserId, int $documentId): string
    {
        $response = $this->imis->request()->timeout(30)->get("/api/v1/recruitment/employees/{$imisUserId}/documents/{$documentId}/file");

        $this->ensure($response->status(), $response->successful());

        return $response->body();
    }

    private function ensure(int $status, bool $ok): void
    {
        if ($ok) {
            return;
        }

        throw new RuntimeException($status === 404
            ? 'IMIS has no current employee record for you.'
            : "IMIS could not provide your records (HTTP {$status}).");
    }
}
