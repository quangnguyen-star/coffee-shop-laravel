<?php

// Mints a signed-in session for QA with the app's own code: php scripts/qa-mint.php <email> [role]
// With --cookie-name it prints the session cookie's name instead. Prints the cookie value on one line.

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$cookieName = config('session.cookie');
if (($argv[1] ?? '') === '--cookie-name') {
    echo $cookieName . "\n";
    exit(0);
}

$email = $argv[1] ?? '';
if ($email === '') {
    fwrite(STDERR, "usage: qa-mint.php <email> [role]\n");
    exit(1);
}

// users.type is stored as an index: 0 user, 1 admin, 2 manager. The default QA user gets no special role.
$types = ['' => 0, 'user' => 0, 'admin' => 1, 'manager' => 2];
$role = strtolower($argv[2] ?? '');
if (!array_key_exists($role, $types)) {
    fwrite(STDERR, "qa-mint: unknown role\n");
    exit(1);
}

$user = User::where('email', $email)->first();
if (!$user) {
    User::create([
        'name' => 'QA ' . ($role !== '' ? $role : 'user'),
        'email' => $email,
        'password' => Str::random(40),
        'type' => $types[$role],
    ]);
    $user = User::where('email', $email)->firstOrFail();
} elseif ($role !== '' && $user->getRawOriginal('type') != $types[$role]) {
    $user->forceFill(['type' => $types[$role]])->save();
}

$store = app('session')->driver();
$store->setId($store->getId());
$store->start();
Auth::guard('web')->login($user);
$store->save();

// The browser holds the session id the way EncryptCookies issues it: prefixed, then encrypted.
$encrypter = app('encrypter');
echo $encrypter->encrypt(CookieValuePrefix::create($cookieName, $encrypter->getKey()) . $store->getId(), false) . "\n";
