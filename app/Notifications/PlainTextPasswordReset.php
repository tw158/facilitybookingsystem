<?php

namespace App\Notifications;

use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;

final class PlainTextPasswordReset extends Notification
{
    public function __construct(public readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): Mailable
    {
        $broker = config('auth.defaults.passwords');

        return (new Mailable)
            ->to($notifiable->getEmailForPasswordReset())
            ->subject('TAR UMT Facilities Booking System - Password Reset')
            ->text('emails.password-reset', [
                'email' => $notifiable->getEmailForPasswordReset(),
                'resetUrl' => route('password.reset', [
                    'token' => $this->token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]),
                'expiryMinutes' => config("auth.passwords.{$broker}.expire"),
            ]);
    }
}
