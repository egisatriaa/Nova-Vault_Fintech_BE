<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Transaction;

class TestMailtrap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:mailtrap';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting Mailtrap API Test via cURL...");
        $token = env('MAILTRAP_API_TOKEN');
        $inboxId = env('MAILTRAP_INBOX_ID');
        
        $user = User::first();
        $emailTo = $user ? $user->email : 'egi.satria22@gmail.com';
        $emailName = $user ? $user->full_name : 'Test User';

        $curl = curl_init();

        $payload = json_encode([
            "to" => [
                ["email" => $emailTo, "name" => $emailName]
            ],
            "from" => [
                "email" => "admin@novawallet.local", 
                "name" => "Nova Wallet Admin"
            ],
            "subject" => "Test API Mailtrap via cURL",
            "html" => "<p>Ini adalah test pengiriman email menggunakan Mailtrap API (cURL).</p>",
            "category" => "Integration Test"
        ]);

        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://sandbox.api.mailtrap.io/api/send/$inboxId",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer $token",
                "Content-Type: application/json"
            ),
        ));

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            $this->error("cURL Error #:" . $err);
        } else {
            $this->info("API Response:");
            $this->line($response);
        }
    }
}
