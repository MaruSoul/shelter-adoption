<?php

namespace App\Enums;

use App\Models\Animal;
use Illuminate\Support\Facades\Cache;

/**
 * Лічильники сторінки «Про нас».
 *
 * Автоматичні рахуються з даних сайту, а збережене в панелі число (value) додається до підрахунку:
 * так притулок враховує тварин, прилаштованих ще до запуску сайту, і далі число росте саме.
 * «Роки роботи» рахуються від року заснування; ручний лічильник показує число як є.
 */
enum AboutCounterKind: string
{
    case Adopted = 'adopted';
    case Looking = 'looking';
    case Volunteers = 'volunteers';
    case Years = 'years';
    case Manual = 'manual';

    /** Скільки секунд кешуються автоматичні підрахунки: щоб сторінка не робила запитів на кожен перегляд. */
    public const CACHE_TTL = 600;

    public function label(): string
    {
        return match ($this) {
            self::Adopted => 'Знайшли дім',
            self::Looking => 'Шукають дім зараз',
            self::Volunteers => 'Волонтери на сайті',
            self::Years => 'Років допомагаємо',
            self::Manual => 'Своє число',
        };
    }

    /** Підказка в панелі: що рахується і що означає поле «число». */
    public function hint(): string
    {
        return match ($this) {
            self::Adopted => 'Тварини зі статусом «Знайшла дім». У полі «Додати до підрахунку» вкажіть, скільки тварин притулок прилаштував до запуску сайту.',
            self::Looking => 'Тварини, які зараз шукають дім. Рахується лише автоматично.',
            self::Volunteers => 'Користувачі, які розмістили на сайті хоча б одну знайдену тварину. Можна додати волонтерів, які допомагають без сайту.',
            self::Years => 'Рахується від року заснування притулку й щороку збільшується саме.',
            self::Manual => 'Число, яке сайт не може порахувати: фестивалі, уроки в школах, стерилізації.',
        };
    }

    /** Типовий підпис на сайті (українською). */
    public function defaultLabel(): string
    {
        return match ($this) {
            self::Adopted => 'тварин знайшли дім',
            self::Looking => 'хвостиків шукають дім зараз',
            self::Volunteers => 'волонтерів допомагають нам',
            self::Years => 'років рятуємо тварин',
            self::Manual => '',
        };
    }

    /** Назва поля з числом у панелі; null – поле не потрібне. */
    public function valueLabel(): ?string
    {
        return match ($this) {
            self::Adopted, self::Volunteers => 'Додати до підрахунку',
            self::Years => 'Рік заснування',
            self::Manual => 'Число',
            self::Looking => null,
        };
    }

    /** @return list<string> */
    public function valueRules(): array
    {
        return match ($this) {
            self::Years => ['required', 'integer', 'min:1900', 'max:'.now()->year],
            self::Manual => ['required', 'integer', 'min:0', 'max:10000000'],
            self::Adopted, self::Volunteers => ['nullable', 'integer', 'min:0', 'max:10000000'],
            self::Looking => ['nullable'],
        };
    }

    /** Автоматична частина числа (без базового значення). */
    public function automatic(): int
    {
        return match ($this) {
            self::Adopted => self::cached('adopted', fn () => Animal::where('status', AnimalStatus::Adopted)->count()),
            self::Looking => self::cached('looking', fn () => Animal::where('status', AnimalStatus::Available)->count()),
            self::Volunteers => self::cached('volunteers', fn () => Animal::query()
                ->where('source', AnimalSource::Volunteer)->whereNotNull('created_by')->distinct()->count('created_by')),
            self::Years, self::Manual => 0,
        };
    }

    /** Число, яке бачать відвідувачі. */
    public function total(int $value): int
    {
        return match ($this) {
            self::Years => max(0, now()->year - $value),
            self::Manual => $value,
            self::Looking => $this->automatic(),
            self::Adopted, self::Volunteers => $this->automatic() + $value,
        };
    }

    public static function forgetCache(): void
    {
        foreach (['adopted', 'looking', 'volunteers'] as $key) {
            Cache::forget('about_counter.'.$key);
        }
    }

    private static function cached(string $key, \Closure $count): int
    {
        return (int) Cache::remember('about_counter.'.$key, self::CACHE_TTL, $count);
    }
}
