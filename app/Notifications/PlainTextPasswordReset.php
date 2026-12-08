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

        $email = $notifiable->getEmailForPasswordReset();
        $data = [
            'resetUrl' => rtrim(config('app.url'), '/').route('password.reset', [
                'token' => $this->token,
                'email' => $email,
            ], false),
            'expiryMinutes' => config("auth.passwords.{$broker}.expire"),
        ];

        return (new Mailable)
            ->to($email)
            ->subject('TAR UMT Facilities Booking System - Password Reset')
            ->view('emails.password-reset', $data)
            ->text('emails.password-reset-text', $data);
    }
}
