{{-- Side panel of the public registration page. $contactPhone / $contactEmail come from Settings → Organisation Details. --}}
<aside class="rg-aside" aria-label="About this application">
    <section class="rg-card rg-side">
        <h2 class="rg-side-title">Before you start</h2>
        <ul class="rg-checklist">
            <li>Your contact number</li>
            <li>Your irrigation area</li>
            <li>The landowner's name and address, if you do not own the farm</li>
            <li>Your official receipt, if you already paid the membership fee</li>
        </ul>
    </section>

    <section class="rg-card rg-side">
        <h2 class="rg-side-title">What happens next</h2>
        <ol class="rg-timeline">
            <li><strong>Submit</strong><span>Send this application online.</span></li>
            <li><strong>Review</strong><span>BFIA checks your details.</span></li>
            <li><strong>Membership</strong><span>You are told the result by email or by your collector.</span></li>
        </ol>
    </section>

    <section class="rg-card rg-side">
        <h2 class="rg-side-title">Need help?</h2>
        <p class="rg-side-text">Ask your collector or contact the BFIA office.</p>
        @if($contactPhone)
            <a class="rg-side-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}"><i class="fas fa-phone" aria-hidden="true"></i> {{ $contactPhone }}</a>
        @endif
        @if($contactEmail)
            <a class="rg-side-link" href="mailto:{{ $contactEmail }}"><i class="fas fa-envelope" aria-hidden="true"></i> {{ $contactEmail }}</a>
        @endif
        <a class="rg-side-link" href="{{ route('privacy') }}"><i class="fas fa-shield-alt" aria-hidden="true"></i> Privacy Notice &amp; Terms</a>
    </section>
</aside>
