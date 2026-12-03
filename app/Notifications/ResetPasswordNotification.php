<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Email reset password berbahasa Indonesia. */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Reset Password Akun '.Setting::get('nama', 'Funfull'))
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang password akunmu.')
            ->action('Buat Password Baru', $url)
            ->line('Tautan ini berlaku selama '.$minutes.' menit.')
            ->line('Abaikan email ini bila kamu tidak meminta reset password.')
            ->salutation('Salam, Tim '.Setting::get('nama', 'Funfull'));
    }
}
