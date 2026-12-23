<?php

declare(strict_types=1);

use GuzzleHttp\Client;

require __DIR__ . '/../vendor/autoload.php';

// Fixture: a disposable Laravel instance with root@example.org as its only account.
$adminPassword = getenv('MONITOR_ADMIN_PASSWORD');
$botKey = getenv('BOT_API_KEY');
if (getenv('APP_ENV') !== 'testing' || !$adminPassword || !$botKey) {
    throw new RuntimeException('Run through scripts/test.sh with the isolated test database.');
}

$client = new Client([
    'base_uri' => rtrim(getenv('TEST_API') ?: 'http://127.0.0.1/api/v1', '/') . '/',
    'timeout' => 10,
    'http_errors' => false,
    'allow_redirects' => false,
]);

function callApi(
    string $method,
    string $path,
    int $expected,
    string $bearer = '',
    array $body = [],
    ?int $chat = null
): mixed {
    global $client;
    $options = ['headers' => ['Accept' => 'application/json']];
    if ($bearer !== '') {
        $options['headers']['Authorization'] = "Bearer $bearer";
    }
    if ($chat !== null) {
        $options['headers']['X-Telegram-Id'] = (string) $chat;
    }
    if ($body) {
        $options['json'] = $body;
    }
    $response = $client->request($method, $path, $options);
    if ($response->getStatusCode() !== $expected) {
        throw new RuntimeException("$method $path expected $expected, received " . $response->getStatusCode());
    }
    $json = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    return $json['data'] ?? null;
}

$login = ['email' => 'member@example.org', 'password' => bin2hex(random_bytes(16))];
$user = callApi('POST', 'auth/register', 201, body: $login + [
    'password_confirmation' => $login['password'],
    'role' => 'SUPER_ADMIN',
]);
if ($user['role'] !== 'ADMIN' || $user['status'] !== 'PENDING') {
    throw new RuntimeException('Invalid registration defaults');
}
callApi('POST', 'auth/login', 403, body: $login);
$root = callApi('POST', 'auth/login', 200, body: [
    'email' => 'root@example.org',
    'password' => $adminPassword,
])['access_token'];
$path = 'users/' . $user['id'] . '/status';
callApi('PATCH', $path, 200, $root, ['status' => 'ACTIVE']);
$tokens = callApi('POST', 'auth/login', 200, body: $login);
$jwt = $tokens['access_token'];
callApi('GET', 'users', 403, $jwt);
callApi('GET', 'bot/recipients', 401, $root);
callApi('GET', 'me', 401, $botKey);
$code = callApi('POST', 'telegram/link', 200, $jwt)['code'];
$binding = ['telegram_id' => 101010, 'code' => $code];
callApi('POST', 'bot/bind', 200, $botKey, $binding);
callApi('POST', 'bot/bind', 422, $botKey, $binding);
callApi('GET', 'bot/me', 200, $botKey, chat: 101010);
callApi('GET', 'bot/users', 403, $botKey, chat: 101010);
callApi('PATCH', $path, 200, $root, ['status' => 'BLOCKED']);
callApi('GET', 'bot/me', 403, $botKey, chat: 101010);
callApi('GET', 'me', 401, $jwt);
callApi('POST', 'auth/refresh', 401, body: ['refresh_token' => $tokens['refresh_token']]);
echo "HTTP authentication, permissions, Telegram binding, and session revocation OK\n";
