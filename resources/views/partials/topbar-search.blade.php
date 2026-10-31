{{--
    Topbar search button and dropdown (admin/partials/topbar, collector/partials/topbar).
    Filled by public/js/shared/search.js from $searchUrl (Admin\SearchController or Collector\SearchController).
--}}
<div class="topbar-search" id="topbarSearch" data-search-url="{{ $searchUrl }}">
    <button type="button" class="topbar-search-btn" id="topbarSearchBtn" aria-label="Search farmers and receipts"
            aria-expanded="false" aria-controls="topbarSearchPanel" title="Search (press /)">
        <i class="fas fa-search" aria-hidden="true"></i>
    </button>
    <div class="topbar-search-panel" id="topbarSearchPanel" hidden>
        <div class="topbar-search-field">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input type="search" id="topbarSearchInput" placeholder="Farmer name, Farmer ID or receipt #"
                   autocomplete="off" maxlength="100" aria-label="Search farmers and receipts">
            <kbd>Esc</kbd>
        </div>
        <div class="topbar-search-results" id="topbarSearchResults" aria-live="polite"></div>
    </div>
</div>
