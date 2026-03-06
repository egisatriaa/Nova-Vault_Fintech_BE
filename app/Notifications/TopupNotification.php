<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\Transaction;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TopupNotification extends Notification
{
    use Queueable;

    public $transaction;

    /**
     * Create a new notification instance.
     */
    public function __construct(Transaction $transaction)
    {
        $this->transaction = $transaction;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Triggers custom method since we replaced default 'mail'
        $this->sendApiEmail($notifiable);
        return [];
    }

    /**
     * Send email via Mailtrap API manually.
     */
    public function sendApiEmail(object $notifiable)
    {
        $token = env('MAILTRAP_API_TOKEN');
        $inboxId = env('MAILTRAP_INBOX_ID');

        if (!$token || !$inboxId) {
            Log::error("Mailtrap API config missing.");
            return;
        }

        $payload = [
            "to" => [
                ["email" => $notifiable->email, "name" => $notifiable->full_name ?? $notifiable->name]
            ],
            "from" => [
                "email" => env('MAIL_FROM_ADDRESS', 'admin@novawallet.local'), 
                "name" => env('MAIL_FROM_NAME', 'Nova Wallet Admin')
            ],
            "subject" => 'Top-Up Berhasil - Nova Wallet',
            "html" => "<p>Halo " . ($notifiable->full_name ?? $notifiable->name) . ",</p>" .
                      "<p>Top-up saldo Anda sebesar Rp " . number_format($this->transaction->amount, 0, ',', '.') . " telah berhasil.</p>" .
                      "<p>Reference Code: " . $this->transaction->reference_code . "</p>" .
                      "<p>Terima kasih telah menggunakan layanan kami!</p>",
            "category" => "Topup"
        ];

        try {
            Http::withToken($token)
                ->post("https://sandbox.api.mailtrap.io/api/send/{$inboxId}", $payload);
        } catch (\Exception $e) {
            Log::error("Failed sending Mailtrap API email: " . $e->getMessage());
        }
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
