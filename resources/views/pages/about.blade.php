{{-- Сторінка «Про нас». Увесь вміст редагується в панелі: «Про нас» (текст, лічильники, команда, партнери) і «SEO». --}}
@php($name = $shelter->tr('name'))
<x-layout :title="__('Про нас')" :seo-title="$seo->tr('title')"
          :description="$seo->tr('description') ?: __('Притулок «:name»: хто ми, скільки тварин уже знайшли дім, наша команда й партнери.', ['name' => $name])">
    <section class="mx-auto max-w-6xl w-full px-6 pt-12 pb-6 flex flex-col gap-5">
        <h1 class="text-4xl md:text-5xl max-w-4xl">{{ $seo->tr('h1') ?: __('Хто ми і чим займаємося') }}</h1>
        @if ($text = $shelter->tr('about_text'))
            <div class="seo-text prose-links text-lg max-w-3xl">{{ \App\Support\SimpleMarkup::block($text) }}</div>
        @endif
    </section>

    @if ($counters->isNotEmpty())
        <section class="mx-auto max-w-6xl w-full px-6 py-8" aria-label="{{ __('Притулок у цифрах') }}">
            <dl class="grid gap-x-4 gap-y-8 sm:gap-x-6 sm:gap-y-10 grid-cols-2 md:grid-cols-[repeat(auto-fit,minmax(200px,1fr))]">
                @foreach ($counters as $counter)
                    @php($tint = ['bg-tint-2', 'bg-tint-4', 'bg-tint-3', 'bg-tint-1'][$loop->index % 4])
                    <div class="flex flex-col items-center text-center gap-3">
                        <dt class="sm:text-lg text-muted max-w-60 order-last">{{ $counter->tr('label') ?: __($counter->kind->defaultLabel()) }}</dt>
                        <dd class="relative flex items-center justify-center h-28 sm:h-32 w-full">
                            {{-- Пляма під числом: декоративна, з власною формою для кожного кольору --}}
                            <span aria-hidden="true" @class(['absolute left-1/2 top-0 -translate-x-1/2 h-full w-32 sm:w-40 about-blob', $tint, 'about-blob-'.($loop->index % 4)])></span>
                            <span class="relative font-display font-extrabold text-4xl sm:text-5xl md:text-6xl tabular-nums">{{ \App\Support\NumberFormat::grouped($counter->total()) }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($team->isNotEmpty())
        <section class="mx-auto max-w-6xl w-full px-6 py-8 flex flex-col gap-6" aria-labelledby="team-heading">
            <h2 id="team-heading" class="text-3xl">{{ __('Наша команда') }}</h2>
            <ul class="grid gap-6 grid-cols-2 sm:grid-cols-[repeat(auto-fill,minmax(200px,1fr))]">
                @foreach ($team as $person)
                    <li class="flex flex-col items-center text-center gap-3">
                        <x-about.photo :person="$person" class="size-32 sm:size-40 rounded-full" />
                        <div class="flex flex-col gap-1">
                            <span class="font-display font-bold text-xl">{{ $person->displayName() }}</span>
                            @if ($role = $person->tr('role'))<span class="text-muted">{{ $role }}</span>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($pets->isNotEmpty())
        <section class="mx-auto max-w-6xl w-full px-6 py-8 flex flex-col gap-6" aria-labelledby="pets-heading">
            <div class="flex flex-col gap-1">
                <h2 id="pets-heading" class="text-3xl">{{ __('Хвостаті помічники') }}</h2>
                <p class="text-muted">{{ __('Вони живуть із нами й допомагають команді щодня.') }}</p>
            </div>
            <ul class="grid gap-6 grid-cols-2 sm:grid-cols-[repeat(auto-fill,minmax(160px,1fr))]">
                @foreach ($pets as $pet)
                    <li class="flex flex-col items-center text-center gap-2">
                        <x-about.photo :person="$pet" class="size-32 rounded-3xl" />
                        <span class="font-display font-bold text-lg">{{ $pet->displayName() }}</span>
                        @if ($note = $pet->tr('role'))<span class="text-sm text-muted">{{ $note }}</span>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($partners->isNotEmpty())
        <section class="mx-auto max-w-6xl w-full px-6 py-8 flex flex-col gap-6" aria-labelledby="partners-heading">
            <h2 id="partners-heading" class="text-3xl">{{ __('Наші партнери') }}</h2>
            <ul class="grid gap-6 grid-cols-[repeat(auto-fill,minmax(240px,1fr))]">
                @foreach ($partners as $partner)
                    <li class="bg-card rounded-3xl border border-line p-6 flex flex-col gap-3">
                        @php($tag = $partner->url ? 'a' : 'div')
                        <{{ $tag }} @if ($partner->url) href="{{ $partner->url }}" target="_blank" rel="noopener" @endif class="flex flex-col gap-3 group">
                            @if ($logo = $partner->logoUrl())
                                <span class="h-20 flex items-center"><img src="{{ $logo }}" alt="{{ $partner->name }}" loading="lazy" class="max-h-20 max-w-full object-contain"></span>
                            @endif
                            <span class="font-display font-bold text-xl group-hover:text-primary">{{ $partner->name }}@if ($partner->url) <span aria-hidden="true">↗</span>@endif</span>
                        </{{ $tag }}>
                        @if ($note = $partner->tr('note'))<p class="text-muted">{{ $note }}</p>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mx-auto max-w-6xl w-full px-6 py-8">
        <div class="rounded-3xl bg-sun-soft p-7 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-1 max-w-2xl">
                <h2 class="text-2xl">{{ __('Долучайтеся') }}</h2>
                <p class="text-muted">{{ __('Візьміть друга додому або підтримайте притулок – кожна допомога рятує хвостиків.') }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('help') }}" class="btn-primary">{{ __('Підтримати притулок') }}</a>
                <a href="{{ route('animals.index') }}" class="btn-outline">{{ __('Знайти друга') }}</a>
            </div>
        </div>
    </section>

    <x-seo-text :seo="$seo" />
</x-layout>
