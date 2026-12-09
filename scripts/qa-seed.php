<?php

// Seeds the QA user's orders with the app's own code: php scripts/qa-seed.php <email>
// Prints one JSON line of the ids the suite reads as QA_SEED_<KEY>. Each call adds new orders and resets the
// balance to a fixed amount, so the refund arithmetic is the same on every call. It also seeds the menu-admin
// journeys: a staff and a customer account with printed passwords, a category and the menu items they start from.

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

$runId = getenv('QA_RUN_ID') ?: Str::random(6);
$suffix = strtolower(Str::random(6));

$makeAccount = function (string $role, int $type) use ($suffix) {
    $accountEmail = "qa+{$role}{$suffix}@example.com";
    $password = Str::random(24);
    DB::table('users')->insert([
        'name' => 'QA ' . $role,
        'email' => $accountEmail,
        'password' => Hash::make($password),
        'type' => $type,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return [$accountEmail, $password];
};
[$staffEmail, $staffPassword] = $makeAccount('staff', 1);
[$customerEmail, $customerPassword] = $makeAccount('customer', 0);

$categoryTitle = "QA RUN {$runId} category {$suffix}";
$categoryId = DB::table('categories')->insertGetId([
    'title' => $categoryTitle,
    'created_at' => now(),
    'updated_at' => now(),
]);

$makeItem = function (string $label, int $price, bool $hidden) use ($categoryId, $runId, $suffix) {
    $title = "QA RUN {$runId} {$label} {$suffix}";
    $id = DB::table('products')->insertGetId([
        'title' => $title,
        'description' => "QA RUN {$runId} {$label} description",
        'image_url' => 'https://example.com/qa.png',
        'category_id' => $categoryId,
        'price' => $price,
        'hidden' => $hidden,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return [(string) $id, $title];
};

$menu = [
    'EDIT' => $makeItem('Edit target', 1111, false),
    'SYNC_WEB' => $makeItem('Web sync target', 2222, false),
    'SYNC_API' => $makeItem('Api sync target', 3333, false),
    'SHOW' => $makeItem('Public shown', 7777, false),
    'HIDDEN' => $makeItem('Public hidden', 9999, true),
    'API6' => $makeItem('Api detail target', 4444, false),
    'HIDE' => $makeItem('Hide target', 5555, false),
];

$out = array_map('strval', $ids) + [
    'REFUND_AMOUNT' => $format($refund),
    'EXPECTED_BALANCE' => $format($startBalance + $refund),
    'EXPECTED_BALANCE_RAW' => (string) ($startBalance + $refund),
    'REFUND_RAW' => (string) $refund,
    'START_BALANCE_RAW' => (string) $startBalance,
    'STAFF_EMAIL' => $staffEmail,
    'STAFF_PASSWORD' => $staffPassword,
    'CUSTOMER_EMAIL' => $customerEmail,
    'CUSTOMER_PASSWORD' => $customerPassword,
    'CATEGORY_ID' => (string) $categoryId,
];
foreach ($menu as $key => [$id, $title]) {
    $out[$key . '_ID'] = $id;
    $out[$key . '_TITLE'] = $title;
}

echo json_encode($out) . "\n";
