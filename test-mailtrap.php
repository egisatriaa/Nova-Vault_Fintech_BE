<?php
use App\Models\User;
use App\Models\Transaction;
use App\Notifications\TopupNotification;

$user = User::first();
$transaction = Transaction::where('type', 'topup')->first();

if($user && $transaction) {
    var_dump("Found user and transaction. Sending...");
    $user->notify(new TopupNotification($transaction));
    var_dump("Topup Notification sent successfully.");
} else {
    var_dump("User or Topup Transaction not found.");
}
