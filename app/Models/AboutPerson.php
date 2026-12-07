<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Ukrainian;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Картка на сторінці «Про нас»: людина з команди (group = team) або хвостатий помічник притулку (group = pet).
 * У role – посада людини чи кілька слів про тварину.
 */
#[Fillable(['group', 'name', 'name_en', 'role', 'role_en', 'photo_path', 'position', 'is_visible'])]
class AboutPerson extends Model
{
    use HasTranslations;

    public const TEAM = 'team';

    public const PET = 'pet';

    public const TRANSLATABLE = ['name', 'role'];

    protected $table = 'about_people';

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    public function scopeShown(Builder $query, string $group): Builder
    {
        return $query->where('group', $group)->where('is_visible', true)->orderBy('position')->orderBy('id');
    }

    /** Імʼя мовою відвідувача; без англійського варіанта – транслітерація, а не кирилиця. */
    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && blank($this->name_en) ? Ukrainian::transliterate($this->name) : (string) $this->tr('name', $locale);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
