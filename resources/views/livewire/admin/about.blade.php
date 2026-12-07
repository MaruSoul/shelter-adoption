@php
    $sections = [
        'counter' => ['Притулок у цифрах', 'Великі числа на кольорових плямах. Більшість рахується з даних сайту, а в панелі можна додати те, що було до сайту.', 'Лічильників ще немає. Додайте перший нижче.'],
        'team' => ['Наша команда', 'Люди притулку: фото, імʼя й посада. Фото обрізається до квадрата.', 'Команди ще немає.'],
        'pet' => ['Хвостаті помічники', 'Тварини, які живуть у притулку й не шукають дім: кішка-адміністраторка, пес-охоронець.', 'Помічників ще немає.'],
        'partner' => ['Партнери', 'Компанії й організації, що допомагають: логотип, посилання й пару слів про допомогу.', 'Партнерів ще немає.'],
    ];
    $add = ['team' => '+ Додати людину', 'pet' => '+ Додати помічника', 'partner' => '+ Додати партнера'];
@endphp
<div>
    <x-admin-nav />
    <div class="mx-auto max-w-4xl px-6 py-8 flex flex-col gap-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-4xl">Про нас</h1>
            <p class="text-muted">Усе, що показується на сторінці
                <a href="{{ app('url')->routeIn('uk', 'about') }}" target="_blank" class="text-primary underline">«Про нас» ↗</a>.
                Порожні розділи на сайті не показуються. Заголовок і SEO-текст сторінки – у розділі
                <a href="{{ route('admin.seo') }}" class="text-primary underline">SEO</a>.</p>
        </div>
        <x-flash :message="$flash" class="!px-0 !pt-0" />

        <form wire:submit="savePage" class="card p-6 flex flex-col gap-5" novalidate data-bi-scope>
            <h2 class="text-2xl">Текст про притулок</h2>
            <x-bilingual label="Хто ми" model="page.about_text" type="textarea" :rows="6"
                         hint="історія, місія, як працюєте; абзаци через порожній рядок, **жирний** і [посилання](https://…) підтримуються" />
            <button type="submit" class="btn-outline self-start min-h-11">Зберегти текст</button>
        </form>

        @foreach ($sections as $key => [$heading, $intro, $empty])
            <section class="flex flex-col gap-3" aria-labelledby="section-{{ $key }}" wire:key="section-{{ $key }}">
                <div class="flex flex-col gap-1">
                    <h2 id="section-{{ $key }}" class="text-2xl">{{ $heading }}</h2>
                    <p class="text-sm text-muted">{{ $intro }}</p>
                </div>

                <div class="card divide-y divide-line">
                    @forelse ($this->lists[$key] as $i => $item)
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3" wire:key="{{ $key }}-{{ $item->id }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="flex flex-col">
                                    <button type="button" wire:click="move('{{ $key }}', {{ $item->id }}, -1)" @disabled($i === 0) class="btn-ghost px-2 min-h-7 disabled:opacity-30" aria-label="Перемістити вище">↑</button>
                                    <button type="button" wire:click="move('{{ $key }}', {{ $item->id }}, 1)" @disabled($loop->last) class="btn-ghost px-2 min-h-7 disabled:opacity-30" aria-label="Перемістити нижче">↓</button>
                                </div>
                                @if ($key === 'counter')
                                    <span class="font-display font-extrabold text-2xl tabular-nums min-w-16 text-center">{{ \App\Support\NumberFormat::grouped($item->total(), 'uk') }}</span>
                                @elseif ($key === 'partner')
                                    @if ($item->logoUrl())<img src="{{ $item->logoUrl() }}" alt="" class="h-10 w-16 object-contain">@endif
                                @else
                                    <x-about.photo :person="$item" class="size-12 rounded-full text-xl" />
                                @endif
                                <div class="flex flex-col min-w-0">
                                    <span class="font-semibold truncate">{{ $this->title($key, $item) }}
                                        @unless ($item->is_visible)<span class="chip bg-tint-1 text-muted text-xs ml-1">сховано</span>@endunless
                                    </span>
                                    <span class="text-sm text-muted truncate">
                                        @if ($key === 'counter'){{ $item->kind->label() }}@elseif ($key === 'partner'){{ $item->url ?: 'без посилання' }}@else{{ $item->role ?: '–' }}@endif
                                    </span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" wire:click="edit('{{ $key }}', {{ $item->id }})" class="btn-ghost min-h-10">Редагувати</button>
                                <button type="button" wire:click="toggle('{{ $key }}', {{ $item->id }})" class="btn-ghost min-h-10">{{ $item->is_visible ? 'Сховати' : 'Показати' }}</button>
                                <button type="button" wire:click="delete('{{ $key }}', {{ $item->id }})" wire:confirm="Видалити «{{ $this->title($key, $item) }}»?" class="btn-ghost min-h-10 text-danger">Видалити</button>
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-muted">{{ $empty }}</p>
                    @endforelse
                </div>

                @if ($section === $key)
                    @include('livewire.admin.partials.about-form')
                @elseif ($section === null)
                    @if ($key === 'counter')
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($kinds as $kind)
                                <button type="button" wire:click="create('counter', '{{ $kind->value }}')" @disabled($kind !== \App\Enums\AboutCounterKind::Manual && in_array($kind->value, $usedKinds, true))
                                        class="text-left rounded-2xl border-[1.5px] border-line bg-card p-4 flex flex-col gap-1 hover:border-primary transition-colors disabled:opacity-40 disabled:hover:border-line">
                                    <span class="font-semibold">+ {{ $kind->label() }}</span>
                                    <span class="text-sm text-muted">{{ $kind->hint() }}</span>
                                </button>
                            @endforeach
                        </div>
                    @else
                        <button type="button" wire:click="create('{{ $key }}')" class="btn-outline self-start min-h-11">{{ $add[$key] }}</button>
                    @endif
                @endif
            </section>
        @endforeach
    </div>
</div>
