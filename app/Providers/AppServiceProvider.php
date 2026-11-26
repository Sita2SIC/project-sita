<?php

namespace App\Providers;

use App\Models\Notifikasi;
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
        // Mengubah isi email reset password bawaan Laravel menjadi bahasa Indonesia
        ResetPassword::toMailUsing(function ($notifiable, $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            return (new MailMessage)
                ->subject('Reset Password Noona Salon')
                ->greeting('Halo, ' . $notifiable->nama_lengkap . '!')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun Noona Salon Anda.')
                ->action('Atur Ulang Password', $url)
                ->line('Link ini berlaku selama 60 menit.')
                ->line('Jika Anda tidak meminta reset password, abaikan saja email ini.')
                ->salutation('Salam, Noona Salon by Cortis');
        });

        // Data lonceng notifikasi dikirim ke header admin dan navbar pelanggan
        View::composer(['layouts.admin.header', 'layouts.pelanggan.navbar'], function ($view) {
            if (Auth::check()) {
                $view->with('notifBelumDibaca', Notifikasi::where('id_user', Auth::id())->belumDibaca()->count());
                $view->with('notifTerbaru', Notifikasi::where('id_user', Auth::id())->latest()->take(5)->get());
            }
        });
    }
}
