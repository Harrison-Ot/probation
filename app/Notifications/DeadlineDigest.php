<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DeadlineDigest extends Notification
{
    /** @return array<int,string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Your private workspace needs attention')->greeting('A reminder for your day')->line('There is upcoming or overdue work in your private workspace. Sign in to review your next steps.')->action('Open your workspace', route('dashboard'))->line('This message contains no case details.');
    }
}
