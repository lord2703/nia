{{-- Kasugtanan (membership agreement) on step 2 of the admin and collector forms. $subtitle and $areaFill differ
     between the two (as on the paper forms); the [data-fill] spans get the farmer's details from register-form.js. --}}
<article class="rg-paper">
    <header class="rg-paper-head">
        <h2 class="rg-paper-title">KASUGTANAN SA PAGPAMIEMBRO</h2>
        <p class="rg-paper-sub">{{ $subtitle }}</p>
    </header>
    <p>Ako, si <strong data-fill="name">_______________</strong>, nga naga-estar sa <strong data-fill="address">_______________</strong>, nagahimo sini nga sugtanan bilang miyembro sang Irrigation Association sa <strong data-fill="{{ $areaFill }}">_______________</strong>.</p>
    <ol>
        <li>Nagapasakop ako sa mga polisiya kag regulasyon sang BFIA kag sang Irrigation Association.</li>
        <li>Nagaako ako nga magbayad sang nakatakda nga kontribusyon sa husto nga oras.</li>
        <li>Aktibo ako nga magsalmot sa mga aktibidad kag miting sang asosasyon.</li>
        <li>Ang pag-apil ko sa IA para sa tama kag husto nga pagpangabudlay sang tubig para sa tanan nga miyembro sa <strong data-fill="area">_______________</strong>.</li>
        <li>Ang sugtanan nga ini epektibo sa petsa nga akon ginsignahan.</li>
    </ol>
    <div class="rg-signatures">
        <div class="rg-signature">
            <div class="rg-signature-line"></div>
            <div class="rg-signature-role">BFIA Representative</div>
            <div class="rg-signature-name">_______________</div>
        </div>
        <div class="rg-signature">
            <div class="rg-signature-line"></div>
            <div class="rg-signature-role">Aplikante/Mangunguma</div>
            <div class="rg-signature-name" data-fill="name">_______________</div>
        </div>
    </div>
</article>
