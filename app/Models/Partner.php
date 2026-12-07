<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Партнер притулку на сторінці «Про нас»: логотип, назва, посилання й короткий опис допомоги. */
#[Fillable(['name', 'url', 'logo_path', 'note', 'note_en', 'position', 'is_visible'])]
class Partner extends Model
{
    use HasTranslations;

    public const TRANSLATABLE = ['note'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    public function scopeShown(Builder $query): Builder
    {
        return $query->where('is_visible', true)->orderBy('position')->orderBy('id');
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }
}
