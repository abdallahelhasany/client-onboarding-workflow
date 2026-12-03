<?php

namespace App\Notifications;

use App\Models\OnboardingStage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OverdueStageReminder extends Notification
{
    use Queueable;

    /** @param OnboardingStage[] $stages */
    public function __construct(public array $stages) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Overdue onboarding stages')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('You own onboarding stages that passed their due date:');

        foreach ($this->stages as $stage) {
            $message->line(sprintf(
                '- %s for %s (due %s)',
                $stage->name,
                $stage->onboarding->client_name,
                $stage->due_date->toFormattedDateString()
            ));
        }

        return $message->action('Open the board', url('/'));
    }
}
