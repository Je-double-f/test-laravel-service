<?php

declare(strict_types=1);

use App\Application\Dto\Credentials;
use App\Application\UseCases\CreateSuperAdminUseCase;
use App\Application\UseCases\PruneHistoryUseCase;
use App\Application\UseCases\RecordLogUseCase;
use App\Domain\Entities\Event;
use App\Domain\Enums\Level;
use App\Domain\Exceptions\Failure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('monitor:admin {email}', function (CreateSuperAdminUseCase $admin) {
    $password = getenv('MONITOR_ADMIN_PASSWORD') ?: $this->secret('Password (12-128 characters)');
    $input = ['email' => $this->argument('email'), 'password' => $password];
    if (
        Validator::make($input, [
            'email' => 'required|email:rfc|max:254',
            'password' => 'required|string|min:12|max:128',
        ])->fails()
    ) {
        $this->error('Invalid email or password length.');
        return 1;
    }
    try {
        $admin->execute(new Credentials($input['email'], $password));
    } catch (Failure $failure) {
        $this->error($failure->getMessage());
        return 1;
    }
    $this->info('Super admin created.');
    return 0;
})->purpose('Create an active super admin');
Artisan::command('monitor:prune', function (PruneHistoryUseCase $prune) {
    $prune->execute();
    $this->info('Expired records pruned.');
});
Artisan::command('monitor:sample {level=ERROR}', function (RecordLogUseCase $record) {
    $level = strtoupper($this->argument('level'));
    if (!in_array($level, Level::names(), true)) {
        return 1;
    }
    $record->execute(
        new Event(constant(Level::class . '::' . $level), 'sample_event', 'laravel', [
            ['file' => __FILE__, 'line' => __LINE__, 'function' => 'sample'],
        ]),
    );
    $this->info('Recorded ' . $level);
    return 0;
});
Schedule::command('monitor:prune')->dailyAt('02:00');
