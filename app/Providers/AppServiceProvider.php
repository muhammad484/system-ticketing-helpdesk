<?php

namespace App\Providers;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Teks tanggal/durasi (diffForHumans, translatedFormat) berbahasa Indonesia.
        Carbon::setLocale('id');

        // Email reset password (FR-14) berbahasa Indonesia.
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Reset Password - Tolong Aku')
                ->greeting("Halo, {$notifiable->name}!")
                ->line('Kami menerima permintaan untuk mengatur ulang password akun Tolong Aku Anda.')
                ->action('Atur Ulang Password', $url)
                ->line("Tautan ini berlaku selama {$minutes} menit dan hanya dapat dipakai satu kali.")
                ->line('Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.')
                ->salutation('Salam, Tim Tolong Aku');
        });

        // Data lonceng notifikasi di sidebar: 30 notifikasi terbaru milik user login.
        View::composer('layouts.sidebar', function ($view) {
            $user = Auth::user();

            if (! $user) {
                return;
            }

            $titles = [
                Notification::TYPE_ASSIGNED => 'Tiket Ditugaskan',
                Notification::TYPE_NEW_COMMENT => 'Komentar Baru',
                Notification::TYPE_STATUS_CHANGED => 'Status Tiket Diperbarui',
            ];

            $view->with('notifications', $user->notifications()
                ->latest('created_at')
                ->limit(30)
                ->get()
                ->map(fn (Notification $n) => [
                    'id' => $n->getKey(),
                    'title' => $titles[$n->type] ?? 'Notifikasi',
                    'message' => $n->message,
                    'time' => $n->created_at->diffForHumans(),
                    // POST: menandai dibaca lalu membuka tiket terkait.
                    'url' => route('notifications.read', $n),
                    'is_read' => $n->isRead(),
                ])
                ->all());
        });
    }
}
