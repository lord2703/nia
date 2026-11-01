{{-- Side panel of the admin and collector registration pages. The name and area follow the form ([data-fill], register-form.js). --}}
<aside class="rg-aside" aria-label="About this registration">
    <span class="rg-id-pill rg-id-pill-side">Farmer ID <strong>{{ $next_farmer_id }}</strong></span>

    <section class="rg-card rg-side">
        <h2 class="rg-side-title">Registration details</h2>
        <dl class="rg-summary">
            <div><dt>Farmer ID</dt><dd>{{ $next_farmer_id }}</dd></div>
            <div><dt>Official receipt no.</dt><dd data-fill="receipt" data-fill-empty="—">—</dd></div>
            <div><dt>Date</dt><dd>{{ \App\Helpers\DateHelper::now()->format('M d, Y') }}</dd></div>
            <div><dt>Farmer</dt><dd data-fill="name" data-fill-empty="—">—</dd></div>
            <div><dt>Irrigation area</dt><dd data-fill="area" data-fill-empty="—">—</dd></div>
        </dl>
    </section>

    <section class="rg-card rg-side">
        <h2 class="rg-side-title">Checklist</h2>
        <ul class="rg-checklist">
            <li>Copy the details from the farmer's signed paper form.</li>
            <li>Check the irrigation area and contact number.</li>
            <li>On step 2, tick the box confirming the farmer signed the form.</li>
        </ul>
    </section>

    <section class="rg-card rg-side rg-side-note">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        @if($role === 'admin')
            <p class="rg-side-text">Saving adds the farmer to the member list right away.</p>
        @else
            <p class="rg-side-text">An admin reviews this registration before the farmer is added. You can follow it under Farmers → My Submissions.</p>
        @endif
    </section>
</aside>
