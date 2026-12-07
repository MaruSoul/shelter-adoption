{{-- Форма запису розділу «Про нас»; поля залежать від розділу ($section) --}}
<form wire:submit="save" class="card p-6 flex flex-col gap-5" novalidate data-bi-scope wire:key="about-form-{{ $section }}-{{ $editingId }}-{{ $form['kind'] ?? '' }}">
    @if ($section === 'counter')
        <div class="flex flex-col gap-1">
            <h3 class="text-xl">{{ $editingId ? 'Редагування' : 'Новий лічильник' }}: {{ $editingKind?->label() }}</h3>
            <p class="text-sm text-muted">{{ $editingKind?->hint() }}</p>
        </div>
        @if ($editingKind?->valueLabel())
            <label class="label">{{ $editingKind->valueLabel() }}@if ($editingKind->valueRules()[0] === 'nullable') <span class="font-normal text-sm text-muted">– необовʼязково</span>@endif
                <input type="number" inputmode="numeric" min="0" wire:model.live.debounce.400ms="form.value" class="field font-normal max-w-48"
                       @if ($editingKind === \App\Enums\AboutCounterKind::Years) placeholder="{{ now()->year - 5 }}" @endif>
                @error('form.value')<span class="error">{{ $message }}</span>@enderror
            </label>
        @endif
        @php($preview = $editingKind && ($editingKind !== \App\Enums\AboutCounterKind::Years || is_numeric($form['value'] ?? null)))
        @if ($preview)
            <p class="rounded-2xl bg-surface px-4 py-3 text-sm">
                На сайті зараз буде: <strong class="font-display text-lg tabular-nums">{{ \App\Support\NumberFormat::grouped($editingKind->total((int) ($form['value'] ?? 0)), 'uk') }}</strong>
                @if (in_array($editingKind, [\App\Enums\AboutCounterKind::Adopted, \App\Enums\AboutCounterKind::Volunteers], true))
                    <span class="text-muted">({{ $editingKind->automatic() }} із сайту + {{ (int) ($form['value'] ?? 0) }} додано)</span>
                @endif
            </p>
        @endif
        <x-bilingual label="Підпис під числом" model="form.label" :required="$editingKind === \App\Enums\AboutCounterKind::Manual" :optional="$editingKind !== \App\Enums\AboutCounterKind::Manual"
                     hint="{{ $editingKind?->defaultLabel() ? 'якщо порожньо – «'.$editingKind->defaultLabel().'»' : 'наприклад, «фестивалів провели»' }}" />
    @else
        <h3 class="text-xl">{{ $editingId ? 'Редагування' : match ($section) { 'team' => 'Нова людина', 'pet' => 'Новий помічник', default => 'Новий партнер' } }}</h3>

        @php($current = $editingId ? $this->lists[$section]->firstWhere('id', $editingId) : null)
        <div class="flex flex-wrap items-center gap-3">
            @if ($image && method_exists($image, 'isPreviewable') && $image->isPreviewable())
                <img src="{{ $image->temporaryUrl() }}" alt="Нове зображення" @class(['border-2 border-dashed border-primary/40', 'size-24 rounded-full object-cover' => $section !== 'partner', 'h-16 max-w-40 object-contain' => $section === 'partner'])>
                <button type="button" wire:click="$set('image', null)" class="btn-ghost text-danger">Скасувати</button>
            @elseif ($section === 'partner' && $current?->logoUrl())
                <img src="{{ $current->logoUrl() }}" alt="" class="h-16 max-w-40 object-contain">
                <button type="button" wire:click="removeImage" wire:confirm="Прибрати логотип?" class="btn-ghost text-danger">Прибрати</button>
            @elseif ($section !== 'partner' && $current?->photoUrl())
                <x-about.photo :person="$current" class="size-24 rounded-full" />
                <button type="button" wire:click="removeImage" wire:confirm="Прибрати фото?" class="btn-ghost text-danger">Прибрати</button>
            @endif
            <label class="btn-outline cursor-pointer">{{ $section === 'partner' ? 'Логотип' : 'Фото' }}…
                <input type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" class="sr-only">
            </label>
            <span wire:loading wire:target="image" class="text-sm text-muted">Завантажуємо…</span>
            <span class="text-sm text-muted">{{ $section === 'partner' ? 'PNG чи WebP з прозорим тлом виглядає найкраще' : 'JPG, PNG чи WebP; обличчя по центру' }}</span>
            @error('image')<span class="error w-full">{{ $message }}</span>@enderror
        </div>

        @if ($section === 'partner')
            <label class="label">Назва *
                <input type="text" wire:model="form.name" class="field font-normal" maxlength="80">
                <span class="text-sm text-muted font-normal">Назва компанії не перекладається; вона ж – alt-текст логотипа.</span>
                @error('form.name')<span class="error">{{ $message }}</span>@enderror
            </label>
            <label class="label">Посилання <span class="font-normal text-sm text-muted">– необовʼязково</span>
                <input type="url" wire:model="form.url" class="field font-normal" inputmode="url" placeholder="https://…">
                @error('form.url')<span class="error">{{ $message }}</span>@enderror
            </label>
            <x-bilingual label="Чим допомагає" model="form.note" optional hint="наприклад, «безкоштовна стерилізація» чи «корм щомісяця»" />
        @else
            <x-bilingual :label="$section === 'pet' ? 'Кличка' : 'Імʼя'" model="form.name" required
                         hint="якщо англійською порожньо – буде транслітерація" />
            <x-bilingual :label="$section === 'pet' ? 'Кілька слів' : 'Посада'" model="form.role" optional
                         :hint="$section === 'pet' ? 'наприклад, «головна по обіймах»' : 'наприклад, «засновниця» чи «ветеринарка»'" />
        @endif
    @endif

    <div class="flex gap-2">
        <button type="submit" class="btn-primary min-h-12 px-8" wire:loading.attr="disabled" wire:target="image,save">Зберегти</button>
        <button type="button" wire:click="cancel" class="btn-ghost min-h-12">Скасувати</button>
    </div>
</form>
