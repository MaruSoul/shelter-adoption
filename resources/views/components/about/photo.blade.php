@props(['person'])
{{-- Фото людини чи тварини; без фото – перша літера імені на кольоровому тлі --}}
@if ($url = $person->photoUrl())
    <img src="{{ $url }}" alt="{{ $person->displayName() }}" width="600" height="600" loading="lazy" {{ $attributes->merge(['class' => 'object-cover bg-surface']) }}>
@else
    <span aria-hidden="true" {{ $attributes->merge(['class' => 'bg-tint-1 text-primary font-display font-extrabold text-5xl flex items-center justify-center']) }}>{{ mb_substr($person->displayName(), 0, 1) }}</span>
@endif
