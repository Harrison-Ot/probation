<?php

namespace App\Notifications;

use App\Models\ReminderEvent;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class DeadlineDigest extends Notification
{
    /** @param Collection<int,ReminderEvent> $events */
    public function __construct(public Collection $events) {}

    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Your case reminder')
            ->greeting('A reminder for your day')
            ->line('You have upcoming or overdue work for:');

        foreach ($this->events as $event) {
            $reminderType = $event->subject_type === 'report' ? 'Report due' : 'Court hearing';
            $message->line("{$reminderType} on {$event->target_date->format('F j, Y')} - Case {$event->caseRecord->reference}, {$event->caseRecord->court_label}.");
        }

        return $message->action('Open your workspace', route('dashboard'));
    }
}
