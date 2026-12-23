<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\Alerts;
use App\Application\Interfaces\Repositories\Logs;
use App\Application\UseCases\PruneHistoryUseCase;
use App\Domain\Entities\Event;
use App\Domain\Entities\User;
use App\Domain\Enums\Level;
use App\Domain\Enums\Role;
use App\Domain\Enums\Status;
use App\Domain\Exceptions\Failure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

require __DIR__ . '/../vendor/autoload.php';
function check(bool $result, string $label): void
{
    if (!$result) {
        throw new RuntimeException($label);
    }
}
function denied(callable $operation, string $why): void
{
    try {
        $operation();
    } catch (Failure $e) {
        check($e->getMessage() === $why, $why);
        return;
    }
    throw new RuntimeException('Missing rejection: ' . $why);
}
$base = dirname(__DIR__) . '/app';
foreach (
    new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $file
) {
    $name = substr($file->getPathname(), strlen($base) + 1);
    check($name === strtolower($name), "Uppercase path $name");
    $layer = explode('/', $name)[0];
    $src = file_get_contents($file->getPathname());
    if (in_array($layer, ['application', 'domain'], true)) {
        foreach (
            [
                'Illuminate\\',
                'App\\Infrastructure\\',
                'App\\Delivery\\',
                'Firebase\\',
                'Symfony\\',
                'Predis\\',
            ] as $forbidden
        ) {
            check(!str_contains($src, $forbidden), "Illegal dependency $name");
        }
        if ($layer === 'domain') {
            check(!str_contains($src, 'App\\Application\\'), "Domain imports application: $name");
        }
    }
}
$admin = new User(1, 'a@example.org', Role::Admin, Status::Active, null, 'irrelevant');
denied(fn () => $admin->requireSuper(), 'forbidden');
check(!str_contains(json_encode($admin->profile()), 'irrelevant'), 'private fields');
check(count(Level::cases()) === 8, 'levels');
check(!Level::WARNING->alerts() && Level::ERROR->alerts(), 'threshold');
$event = new Event(Level::ERROR, 'test_error', 'laravel', [
    ['file' => '/private/code.php', 'line' => 42, 'function' => 'test', 'args' => ['secret']],
]);
check(
    $event->trace === [['file' => 'code.php', 'line' => 42, 'function' => 'test']],
    'trace sanitization',
);
check(!new Event(Level::ERROR, 'delivery_failed', 'bot')->notify(), 'no loops');
echo "Architecture and domain OK\n";
if (in_array('--unit', $argv, true)) {
    exit(0);
}
if (getenv('APP_ENV') !== 'testing') {
    fwrite(STDERR, "Run in a disposable test environment.\n");
    exit(1);
}
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
DB::beginTransaction();
try {
    $logs = app(Logs::class);
    $alerts = app(Alerts::class);
    $uid = DB::table('users')->insertGetId([
        'email' => 'test-' . bin2hex(random_bytes(8)) . '@example.org',
        'password_hash' => 'not-a-login',
        'role' => 'ADMIN',
        'status' => 'ACTIVE',
        'telegram_id' => 1921232,
    ]);
    $secret = 'DO_NOT_LOG_' . bin2hex(random_bytes(10));
    Log::notice($secret, ['password' => $secret]);
    report(new RuntimeException($secret));
    $exception = DB::table('events')->where('code', 'unhandled_exception')->first();
    check($exception !== null && str_contains($exception->trace, 'run.php'), 'automatic error capture');
    check(!str_contains(json_encode(DB::table('events')->get()), $secret), 'secret in log');
    DB::table('deliveries')->delete();
    foreach (Level::cases() as $level) {
        $logs->record(new Event($level, 'test_levels'));
    }
    check(DB::table('events')->where('code', 'test_levels')->count() === 8, 'all levels');
    check(DB::table('deliveries')->count() === 4, 'alert threshold');
    DB::table('deliveries')->delete();
    for ($n = 0; $n < 12; $n++) {
        $logs->record($event);
    }
    $batch = $alerts->claim();
    check(
        count($batch) === 1 && $batch[0]['kind'] === 'first' && $alerts->claim() === [],
        'exclusive lease',
    );
    $first = $batch[0];
    DB::table('deliveries')
        ->where('id', $first['id'])
        ->update(['leased_until' => 0]);
    $retry = $alerts->claim()[0];
    denied(fn () => $alerts->acknowledge($first['id'], $first['lease'], false), 'stale_lease');
    $alerts->acknowledge($retry['id'], $retry['lease'], false);
    DB::table('deliveries')
        ->where('kind', 'summary')
        ->update(['due_at' => time() - 1]);
    $summary = $alerts->claim();
    check(count($summary) === 1 && $summary[0]['amount'] === 12, 'one summary');
    DB::table('events')
        ->where('code', 'test_levels')
        ->update(['last_seen_at' => now()->subDays(4)]);
    app(PruneHistoryUseCase::class)->execute();
    check(DB::table('events')->where('code', 'test_levels')->count() === 7, 'retention');
    echo "Logging, privacy, retry, summary and retention OK\n";
} finally {
    DB::rollBack();
}
