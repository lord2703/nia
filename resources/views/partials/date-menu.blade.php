{{--
    "Date Range" button that opens a calendar for picking the first and last day (js/shared/filter-menu.js).
    The two fields keep the ids the pages read. $from, $to: YYYY-MM-DD or empty.
    $onchange: page function to call after a change; without it the fields drive shared/live-search.js.
--}}
<div class="filter-menu" data-filter-menu data-date-menu data-name="Date Range">
    <button type="button" class="btn-filter" aria-haspopup="dialog" aria-expanded="false">
        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
        <span class="filter-menu-label">Date Range</span>
        <i class="fas fa-chevron-down filter-menu-chevron" aria-hidden="true"></i>
    </button>
    <div class="filter-menu-panel date-menu-panel" role="dialog" aria-label="Date range" hidden>
        <div class="date-menu-fields">
            @foreach(['from' => ['dateFrom', 'From', $from ?? ''], 'to' => ['dateTo', 'To', $to ?? '']] as $param => [$id, $label, $value])
                <div>
                    <label for="{{ $id }}">{{ $label }}</label>
                    <input type="date" id="{{ $id }}" value="{{ $value }}" autocomplete="off" data-own-calendar
                           @if(isset($onchange)) onchange="{{ $onchange }}()" @else data-live-search="{{ $param }}" @endif>
                </div>
            @endforeach
        </div>
        <p class="date-menu-hint" aria-live="polite"></p>
        <div class="dp dp-inline"></div>
        <div class="date-menu-foot">
            <button type="button" data-range="today">Today</button>
            <button type="button" data-range="month">This month</button>
            <button type="button" class="date-menu-clear" data-range="clear">Clear</button>
        </div>
    </div>
</div>
