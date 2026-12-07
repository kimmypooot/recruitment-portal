<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ImisProfileAddressChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly User $applicant,
        private readonly string $oldAddress,
        private readonly string $newAddress,
        private readonly int $vacancyCount,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->applicant->full_name;

        return (new MailMessage)
            ->subject("Address Updated: {$name} (IMIS Sync)")
            ->greeting("Hello {$notifiable->first_name},")
            ->line("An internal applicant's residential address has been updated via IMIS profile sync.")
            ->line("**Applicant:** {$name}")
            ->line("**Email:** {$this->applicant->email}")
            ->line("**IMIS User ID:** {$this->applicant->imis_user_id}")
            ->line("**Affected Vacancies:** {$this->vacancyCount} active application(s)")
            ->line('')
            ->line('**Previous Address:**')
            ->line($this->oldAddress ?: '—')
            ->line('')
            ->line('**New Address:**')
            ->line($this->newAddress ?: '—')
            ->line('')
            ->line('This may affect their eligibility or place of assignment for the vacancies they applied to.')
            ->action('View Applicant', url("/admin/applications?search={$name}"))
            ->line('Review their applications to determine if any action is needed.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'imis_address_changed',
            'applicant_id' => $this->applicant->id,
            'applicant_name' => $this->applicant->full_name,
            'applicant_email' => $this->applicant->email,
            'old_address' => $this->oldAddress,
            'new_address' => $this->newAddress,
            'vacancy_count' => $this->vacancyCount,
        ];
    }
}
