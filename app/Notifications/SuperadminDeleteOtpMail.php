<?php

namespace App\Notifications;

use App\Support\SuperadminDeleteOtp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SuperadminDeleteOtpMail extends Notification
{
    use Queueable;

    public function __construct(public readonly string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) ceil(SuperadminDeleteOtp::TTL_SECONDS / 60);

        return (new MailMessage)
            ->subject('Superadmin delete confirmation code')
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line('Someone (hopefully you) is about to delete a superadmin account.')
            ->line('Your confirmation code is:')
            ->line('**'.$this->code.'**')
            ->line('This code expires in '.$minutes.' minutes.')
            ->line('If you did not request this, secure your account immediately and do not share the code.');
    }
}
