<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TransferNotification extends Notification
{
    use Queueable;

    public $transaction;
    public $type; // 'sender' or 'receiver'
    public $otherUser;

    /**
     * Create a new notification instance.
     */
    public function __construct(Transaction $transaction, string $type, User $otherUser)
    {
        $this->transaction = $transaction;
        $this->type = $type;
        $this->otherUser = $otherUser;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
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

        if (!$token || !$inboxId) return;

        $amountFormatted = 'Rp ' . number_format($this->transaction->amount, 0, ',', '.');
        $name = $notifiable->full_name ?? $notifiable->name;
        
        if ($this->type === 'sender') {
            $subject = 'Transfer Berhasil - Nova Wallet';
            $message = "Anda telah berhasil mengirimkan dana sebesar $amountFormatted kepada {$this->otherUser->full_name} ({$this->otherUser->account_number}).";
        } else {
            $subject = 'Dana Masuk - Nova Wallet';
            $message = "Anda telah menerima dana sebesar $amountFormatted dari {$this->otherUser->full_name} ({$this->otherUser->account_number}).";
        }

        $html = "<p>Halo $name,</p>" .
                "<p>$message</p>" .
                "<p>Reference Code: {$this->transaction->reference_code}</p>" .
                "<p>Terima kasih telah menggunakan layanan kami!</p>";

        $payload = [
            "to" => [
                ["email" => $notifiable->email, "name" => $name]
            ],
            "from" => [
                "email" => env('MAIL_FROM_ADDRESS', 'admin@novawallet.local'), 
                "name" => env('MAIL_FROM_NAME', 'Nova Wallet Admin')
            ],
            "subject" => $subject,
            "html" => $html,
            "category" => "Transfer"
        ];

        try {
            Http::withToken($token)->post("https://sandbox.api.mailtrap.io/api/send/{$inboxId}", $payload);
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
