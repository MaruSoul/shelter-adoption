<?php

use App\Models\User;
use Database\Seeders\DictionarySeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(DictionarySeeder::class))
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

// Інтеграційні тести з кількома зʼєднаннями з БД: дані фіксуються, тому базу очищає truncate
pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->beforeEach(fn () => $this->seed(DictionarySeeder::class))
    ->in('Integration');

function admin(): User
{
    return User::factory()->admin()->create();
}

function volunteer(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

/** Адреса англійської версії публічної сторінки: enRoute('animals.show', $animal) → /en/pets/... */
function enRoute(string $name, mixed $parameters = []): string
{
    return app('url')->routeIn('en', $name, $parameters);
}
