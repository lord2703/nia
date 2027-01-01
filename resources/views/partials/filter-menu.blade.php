{{--
    Filter button that opens a list (js/shared/filter-menu.js).
    $name: button text while nothing is picked. $icon: Font Awesome class. $options: value => label, '' being "all".
    $current: picked value. $pick: name of the page's function, called with the new value.
--}}
@php
    $current = (string) $current;
    $pickedLabel = $current === '' ? null : ($options[$current] ?? $current);
@endphp
<div class="filter-menu" data-filter-menu data-name="{{ $name }}">
    <button type="button" class="btn-filter {{ $pickedLabel ? 'is-set' : '' }}" aria-haspopup="menu" aria-expanded="false">
        <i class="fas {{ $icon }}" aria-hidden="true"></i>
        <span class="filter-menu-label">{{ $pickedLabel ? "$name: $pickedLabel" : $name }}</span>
        <i class="fas fa-chevron-down filter-menu-chevron" aria-hidden="true"></i>
    </button>
    <div class="filter-menu-panel" role="menu" aria-label="{{ $name }}" hidden>
        @foreach($options as $value => $label)
            <button type="button" class="filter-option" role="menuitemradio" tabindex="-1" aria-checked="{{ (string) $value === $current ? 'true' : 'false' }}"
                    data-value="{{ $value }}" onclick="{{ $pick }}(this.dataset.value)">
                <span>{{ $label }}</span>
                <i class="fas fa-check" aria-hidden="true"></i>
            </button>
        @endforeach
    </div>
</div>
