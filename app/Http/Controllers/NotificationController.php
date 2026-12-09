<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Notifications\AppointmentSelectedByAa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $page = $user->notifications()
            ->latest()
            ->paginate(min(max($request->integer('per_page', 50), 1), 50));

        $notifications = $page->getCollection()
            ->map(function ($notification) {
                $data = $notification->data;

                if (! isset($data['message'])) {
                    $data['message'] = match ($data['type'] ?? '') {
                        'exam_scheduled' => 'You have been scheduled for an examination.',
                        'bei_scheduled' => 'You have been scheduled for a Behavioral Event Interview.',
                        default => 'You have a new notification.',
                    };
                }

                return [
                    'id' => $notification->id,
                    'data' => $data,
                    'kind' => $this->kind($data),
                    'url' => $this->url($data),
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at,
                ];
            })
            ->values();

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications()->count(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
        ]);
    }

    /** Marks one of the user's own notifications read. */
    public function markRead(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json(['message' => 'ok']);
    }

    /**
     * Where a notification leads, or null when there is nowhere useful to go.
     *
     * @param  array<string, mixed>  $data
     */
    private function url(array $data): ?string
    {
        return match (true) {
            ($data['action'] ?? null) === 'appointed' => '/hrmpsb/aa-decisions',
            isset($data['application_id']), isset($data['type']) && in_array($data['type'], ['exam_scheduled', 'bei_scheduled'], true) => '/applicant/applications',
            default => null,
        };
    }

    /**
     * A short category for the label shown beside the message.
     *
     * @param  array<string, mixed>  $data
     */
    private function kind(array $data): string
    {
        return match (true) {
            ($data['action'] ?? null) === 'appointed' => 'appointment',
            in_array($data['type'] ?? null, ['exam_scheduled', 'bei_scheduled'], true) => 'schedule',
            isset($data['new_status']) => 'status',
            default => 'application',
        };
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()
            // Opening AA Decisions reads only those notices.
            ->when($request->boolean('appointments'), fn ($query) => $query->where('type', AppointmentSelectedByAa::class))
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'ok']);
    }
}
