{{-- resources/views/lands/card.blade.php --}}
@php
    $isUnavailable = !$land->active;
    $area = $land->formattedArea();
    $pricePerSquareMeter = $land->formattedPricePerSquareMeter();
    $features = $land->features();
@endphp
<div @class(['card overflow-hidden', 'card-inactive' => $isUnavailable])>
    <div class="p-6">
        <div class="flex items-start justify-between gap-3 mb-3">
            <div class="flex flex-wrap items-center gap-2">
                @if($isUnavailable)
                    <span class="bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300 text-xs font-medium px-2.5 py-0.5 rounded" title="La inmobiliaria ya no lo ofrece">🚫 No disponible</span>
                @endif
                @if($land->hasPriceDrop())
                    <span class="bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 text-xs font-medium px-2.5 py-0.5 rounded" title="Antes: {{ $land->previousPrice()->formattedPrice() }}">📉 Bajó de precio</span>
                @endif
                <span class="text-xs text-gray-500 dark:text-gray-400" title="{{ $land->created_at->format('d/m/Y H:i') }}">{{ Str::ucfirst($land->detectedForHumans()) }}</span>
            </div>
            @if($land->price_amount)
                <span class="shrink-0 text-right whitespace-nowrap">
                    @if($land->hasPriceDrop())
                        <span class="block text-sm text-gray-500 dark:text-gray-400 line-through" title="Precio anterior">{{ $land->previousPrice()->formattedPrice() }}</span>
                    @endif
                    <span class="text-lg font-bold leading-tight text-green-600">{{ $land->formattedPrice() }}</span>
                </span>
            @else
                <span class="shrink-0 text-sm font-semibold text-gray-600 dark:text-gray-300">{{ $land->formattedPrice() ?? 'Consultar precio' }}</span>
            @endif
        </div>

        <h3 class="card-title mb-3">
            <a href="{{ $land->source }}" class="hover:text-blue-600 hover:underline transition-colors duration-200" target="_blank" rel="noopener noreferrer">
                {{ $land->content }}
            </a>
        </h3>

        @if($area)
            <ul class="card-meta mb-3 space-y-0.5">
                <li>📐 {{ $area }}@if($pricePerSquareMeter) · {{ $pricePerSquareMeter }}@endif</li>
            </ul>
        @endif

        @if(!empty($features))
            <ul class="card-description mb-4 space-y-0.5">
                @foreach($features as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>
        @endif

        @if($land->locationLabel())
            <span class="card-location text-sm" title="{{ $land->location }}">📍 {{ $land->locationLabel() }}</span>
        @endif
    </div>
</div>
