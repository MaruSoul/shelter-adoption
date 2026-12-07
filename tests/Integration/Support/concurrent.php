<?php

/*
 * Окремий процес PHP для інтеграційного тесту одночасного подання й прилаштування.
 * Відкриває транзакцію, блокує рядок тварини (SELECT … FOR UPDATE), друкує «locked»,
 * тримає блокування заданий час і виконує дію в межах тієї ж транзакції:
 *
 *   php concurrent.php adopt  <animal_id> <application_id> <admin_id> <hold_ms> <database>
 *   php concurrent.php submit <animal_id> <email>          <region_id> <hold_ms> <database>
 *
 * Останній аргумент – назва тестової бази: процес відмовляється працювати з будь-якою іншою.
 */

use App\Models\AdoptionApplication;
use App\Models\Animal;
use App\Models\User;
use App\Services\ApplicationWorkflow;
use App\Services\SubmitAdoptionApplication;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $action, $animalId, $arg, $extra, $holdMs, $database] = $argv;

if (DB::connection()->getDatabaseName() !== $database) {
    fwrite(STDERR, 'Wrong database: '.DB::connection()->getDatabaseName().PHP_EOL);
    exit(2);
}

try {
    DB::transaction(function () use ($action, $animalId, $arg, $extra, $holdMs) {
        $animal = Animal::query()->lockForUpdate()->findOrFail((int) $animalId);
        fwrite(STDOUT, 'locked'.PHP_EOL);
        fflush(STDOUT);
        usleep((int) $holdMs * 1000);

        if ($action === 'adopt') {
            app(ApplicationWorkflow::class)->adopt(
                AdoptionApplication::query()->findOrFail((int) $arg),
                User::query()->findOrFail((int) $extra),
            );
        } else {
            app(SubmitAdoptionApplication::class)->handle($animal, [
                'name' => 'Паралельна анкета',
                'email' => $arg,
                'phone' => '+380671234567',
                'region_id' => (int) $extra,
                'contact_channels' => ['phone'],
            ], null, '127.0.0.2');
        }
    });
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e).': '.$e->getMessage().PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'done'.PHP_EOL);
