<?php

// Seeds the QA user's orders with the app's own code: php scripts/qa-seed.php <email>
// Prints one JSON line of the ids the suite reads as QA_SEED_<KEY>. Each call adds new orders and resets the
// balance to a fixed amount, so the refund arithmetic is the same on every call.

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$email = $argv[1] ?? '';
if (strpos($email, 'qa+') !== 0) {
    fwrite(STDERR, "qa-seed: the email must be a qa+ identity\n");
    exit(1);
}

$startBalance = 100000;
$refund = 25000;

$user = User::where('email', $email)->first();
if (!$user) {
    User::create([
        'name' => 'QA user',
        'email' => $email,
        'password' => Str::random(40),
        'type' => 0,
    ]);
    $user = User::where('email', $email)->firstOrFail();
}

$user->forceFill(['balance' => $startBalance])->save();

$makeOrder = function (string $status, int $total) use ($user) {
    return DB::table('orders')->insertGetId([
        'user_id' => $user->id,
        'total_price' => $total,
        'status' => $status,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
};

$ids = [
    'PROCESSING_ORDER_ID' => $makeOrder('In Process', 18000),
    'SUCCESS_ORDER_ID' => $makeOrder('Successful', 21000),
    'CANCELLED_ORDER_ID' => $makeOrder('Cancelled', 15000),
    'CANCEL_ORDER_ID' => $makeOrder('In Process', $refund),
];

$format = fn (int $n) => number_format($n, 2, ',', '.');

echo json_encode(array_map('strval', $ids) + [
    'REFUND_AMOUNT' => $format($refund),
    'EXPECTED_BALANCE' => $format($startBalance + $refund),
    'EXPECTED_BALANCE_RAW' => (string) ($startBalance + $refund),
    'REFUND_RAW' => (string) $refund,
    'START_BALANCE_RAW' => (string) $startBalance,
]) . "\n";
