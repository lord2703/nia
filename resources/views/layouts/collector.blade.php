<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <input type="hidden" id="sessionRole" value="collector">
    <title>@yield('title', 'NIA Portal') | NIA Portal</title>

    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">

    {{--
        layout.css carries the shared chrome: :root color variables, base
        reset, sidebar/topbar/notifications. Every other collector CSS file
        depends on the variables and reset defined here — it must load
        first, before any page-specific stylesheet below.
    --}}
    <link rel="stylesheet" href="{{ asset('css/collector/layout.css') }}">

    {{--
        FIX: Load ALL page CSS files upfront in the layout.
        This way AJAX navigation never needs to inject/remove <link> tags —
        all styles are always present regardless of which page is active.
        The small overhead (~6 CSS files) is negligible.
    --}}
    <link rel="stylesheet" href="{{ asset('css/collector/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/contributions.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/farmers.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/overdue.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/profile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/receipts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/record.css') }}">

    {{--
        @yield('styles') is kept ONLY for truly page-specific inline <style> blocks
        (the small <style> snippets inside some blade files like pagination styles).
        It no longer loads <link> tags — those are all above.
    --}}
    @yield('styles')
</head>
<body>
<div class="collector-bg"></div>
<div class="collector-overlay"></div>

<button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
    <i class="fas fa-bars"></i>
</button>

@include('collector.partials.sidebar')

<main class="main-content" id="mainContent">
    @include('collector.partials.topbar')

    <div class="page-body">
        @yield('content')
    </div>
</main>

{{--
    FIX: All page JS loaded once in layout — functions are always available.
    No need to re-inject scripts on AJAX navigation.
--}}
<script src="{{ asset('js/collector/contribution.js') }}"></script>
<script src="{{ asset('js/collector/farmers.js') }}"></script>
<script src="{{ asset('js/collector/overdue.js') }}"></script>
<script src="{{ asset('js/collector/receipts.js') }}"></script>
<script src="{{ asset('js/collector/record.js') }}"></script>
<script src="{{ asset('js/collector/notification.js') }}"></script>
<script src="{{ asset('js/collector/navigate.js') }}"></script>
<script src="{{ asset('js/collector/layout.js') }}"></script>

@yield('scripts')
</body>
</html>