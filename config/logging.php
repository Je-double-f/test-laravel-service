<?php

declare(strict_types=1);
// Laravel still dispatches MessageLogged. Only SafeRecorder may persist log data.
return [
    'default' => 'safe',
    'channels' => ['safe' => ['driver' => 'monolog', 'handler' => Monolog\Handler\NullHandler::class]],
];
