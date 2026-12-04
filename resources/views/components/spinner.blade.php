{{-- Loading spinner: the casita of the logo drawing itself in a loop (.spinner in resources/css/app.css).
     Size and spacing come from the classes passed in (default w-5 h-5). --}}
<svg {{ $attributes->merge(['class' => 'spinner w-5 h-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
    <path pathLength="1" d="M3 10 L11 14 L19 10 L19 17 L11 21 L3 17 Z" />
    <path pathLength="1" d="M11 14 V21" />
    <path pathLength="1" d="M3 10 L7 3 L15 7 L11 14" />
    <path pathLength="1" d="M15 7 L19 10" />
</svg>
