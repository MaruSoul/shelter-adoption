<?php

use App\Enums\AnimalStatus;
use App\Enums\ApplicationStatus;
use App\Exceptions\AnimalUnavailableException;
use App\Models\AdoptionApplication;
use App\Models\Animal;
use App\Models\Region;
use App\Services\ApplicationWorkflow;
use App\Services\SubmitAdoptionApplication;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/*
 * Інтеграційні тести одночасного подання анкети й прилаштування (NFR-02).
 * Другий учасник гонки – окремий процес PHP зі своїм зʼєднанням із PostgreSQL,
 * тому дані тут фіксуються в базі (DatabaseTruncation), а не відкочуються.
 */

const HOLD_MS = 1500;

/** Запускає concurrent.php і чекає, доки процес заблокує рядок тварини. */
function startRival(string $action, array $args): Process
{
    $process = new Process([
        PHP_BINARY, base_path('tests/Integration/Support/concurrent.php'),
        $action, ...array_map('strval', $args), (string) HOLD_MS, DB::connection()->getDatabaseName(),
    ], base_path(), timeout: 30);

    $process->start();
    $process->waitUntil(fn (string $type, string $output) => str_contains($output, 'locked'));

    return $process;
}

function submitAs(Animal $animal, string $email): AdoptionApplication
{
    return app(SubmitAdoptionApplication::class)->handle($animal, [
        'name' => 'Олена',
        'email' => $email,
        'phone' => '+380671234567',
        'region_id' => Region::query()->value('id'),
        'contact_channels' => ['phone'],
    ], null, '127.0.0.1');
}

it('анкета, подана під час прилаштування, чекає на блокування й отримує відмову', function () {
    $animal = Animal::factory()->create();
    $winner = AdoptionApplication::factory()->for($animal)->status(ApplicationStatus::MeetingScheduled)->create();

    // Суперник блокує тварину й прилаштовує її за анкетою $winner
    $rival = startRival('adopt', [$animal->id, $winner->id, admin()->id]);

    $started = microtime(true);
    expect(fn () => submitAs($animal, 'late@example.com'))->toThrow(AnimalUnavailableException::class);
    $waitedMs = (microtime(true) - $started) * 1000;

    $rival->wait();

    expect($rival->getExitCode())->toBe(0, $rival->getErrorOutput())
        ->and($waitedMs)->toBeGreaterThan(HOLD_MS * 0.6)
        ->and($animal->fresh()->status)->toBe(AnimalStatus::Adopted)
        ->and(AdoptionApplication::query()->where('email', 'late@example.com')->exists())->toBeFalse()
        ->and(AdoptionApplication::query()->where('animal_id', $animal->id)->active()->count())->toBe(0);
});

it('прилаштування чекає на анкету, подану раніше, і закриває її', function () {
    $animal = Animal::factory()->create();
    $winner = AdoptionApplication::factory()->for($animal)->status(ApplicationStatus::MeetingScheduled)->create();
    $region = Region::query()->value('id');

    // Суперник блокує тварину й подає нову анкету
    $rival = startRival('submit', [$animal->id, 'early@example.com', $region]);

    $started = microtime(true);
    app(ApplicationWorkflow::class)->adopt($winner->fresh(), admin());
    $waitedMs = (microtime(true) - $started) * 1000;

    $rival->wait();

    $early = AdoptionApplication::query()->where('email', 'early@example.com')->first();

    expect($rival->getExitCode())->toBe(0, $rival->getErrorOutput())
        ->and($waitedMs)->toBeGreaterThan(HOLD_MS * 0.6)
        ->and($early)->not->toBeNull()
        ->and($early->status)->toBe(ApplicationStatus::Closed)
        ->and($winner->fresh()->status)->toBe(ApplicationStatus::Adopted)
        ->and(AdoptionApplication::query()->where('animal_id', $animal->id)->active()->count())->toBe(0);
});
