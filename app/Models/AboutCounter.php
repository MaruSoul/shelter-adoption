<?php

namespace App\Models;

use App\Enums\AboutCounterKind;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Лічильник сторінки «Про нас»: що рахувати – App\Enums\AboutCounterKind, value – базове число. */
#[Fillable(['kind', 'value', 'label', 'label_en', 'position', 'is_visible'])]
class AboutCounter extends Model
{
    use HasTranslations;

    public const TRANSLATABLE = ['label'];

    protected function casts(): array
    {
        return ['kind' => AboutCounterKind::class, 'value' => 'integer', 'is_visible' => 'boolean'];
    }

    public function scopeShown(Builder $query): Builder
    {
        return $query->where('is_visible', true)->orderBy('position')->orderBy('id');
    }

    public function total(): int
    {
        return $this->kind->total($this->value);
    }
}
