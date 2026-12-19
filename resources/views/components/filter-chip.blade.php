{{-- fragment: appended to the link, e.g. "filtros" so the filter sheet opens again after the reload. --}}
@props(['chip', 'fragment' => null])

<a href="{{ $chip['url'] }}{{ $fragment ? '#'.$fragment : '' }}" @class(['filter-chip', 'filter-chip-active' => $chip['active']]) @if($chip['active']) aria-current="true" @endif>{{ $chip['label'] }}</a>
