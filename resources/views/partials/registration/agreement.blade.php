{{-- Kasugtanan sa Pagpamiembro on step 2, word for word from BFIA's paper form. Every blank can be typed in: those
     marked 'copy' repeat step 1 and change together with it. Signatures may also be left empty and signed on the printed copy. --}}
<article class="rg-paper">
    <header class="rg-paper-head">
        <h2 class="rg-paper-title">KASUGTANAN SA PAGPAMIEMBRO</h2>
    </header>
    <div class="rg-paper-date">@include('partials.registration.blank', ['name' => 'agreement_date', 'label' => "Petsa", 'type' => 'date'])(PETSA)</div>
    <p>SA MGA HUNTA DIREKTIBA<br>@include('partials.registration.blank', ['name' => 'association_name', 'label' => "Name of the Irrigators' Association", 'copy' => true]) Irrigators' Association, Inc.<br>@include('partials.registration.blank', ['name' => 'agreement_town', 'label' => "Town", 'print' => '___________________']), Antique</p>
    <p>MGA GINOO:</p>
    <p>Ako si @include('partials.registration.blank', ['name' => 'name', 'label' => "Ngalan sang Mangunguma", 'copy' => true]) sa husto nga edad, may asawa o bana/soltero o dalaga, naga-uli sa @include('partials.registration.blank', ['name' => 'address', 'label' => "Puloy-an (Address)", 'copy' => true, 'max' => 255, 'class' => 'rg-fill-wide']) nagapasugot nga mangin miembro sang @include('partials.registration.blank', ['name' => 'association_name', 'label' => "Name of the Irrigators' Association", 'copy' => true]) Irrigators Association, Inc. nga nasakupan sang @include('partials.registration.blank', ['name' => 'irrigation_system', 'label' => "Name of the Irrigation System"]) Irrigation System. Ako nakapamati na sang mga paathag nga ginhatag sang mga opisyales sang Irrigators' Association kag nahangpan ko ang katuyuan kag mga pagsulundan sang Asosasyon.</p>
    <p>Bilang matuod nga miembro, ako nagapasugot sa mga masunod nga kondisyones:</p>
    <ol>
        <li>Sa pagtuman sang mga probisyon, sang Artikulo sang Pag-ulolupod, Pangkasuguan (By laws) kag iban pa nga mga polisa nga gin-aprobahan sang General Assembly kag pagkasugot sang penalidad nga igahatag sa akon suno sa laye sang Asosasyon.</li>
        <li>Sa pagtambong sang tanan nga meeting, konperensya kag mga seminar nga ginapatigayon sang Hunta Direktiba kag iban pa nga ahensya sang Gobyerno sa pagpauswag sang produksyon.</li>
        <li>Sa pagbayad sang nakaigo nga Irrigation Service Fee (ISF) Irrigation Fee (IF), Membership Fee, Annual Dues kag iban pa nga balayran sa hunto nga tion.</li>
        <li>Sa paghatag sang boluntaryo nga serbisyo sa pagmentinar sang mga pasilidades kag estraktura nga sakup sang asosasyon para madevelop ang &ldquo;Sense of Ownership and Belongingness&rdquo; sa Irrigation System.</li>
        <li>Sa pagtuman sang mga plano sang IA nahanungod sap ag-implementar sang Cropping Calendar and Pattern of Planting (CCPP) kag Water Delivery and Distribution (WDD).</li>
        <li>Sa pagpartisipar sa tanan nga aktibidades sang IA para sa tayuyon kag mayo nga pagdumalahan.</li>
        <li>Sa pag-asumer sa mga responsibilidad, pagsunod kag pagsakdag sang mga kondisyones kag kasugtanan nga ginpasar sang NIA kag IA sa pagdumala kag pagmentinar sang Irrigation system.</li>
    </ol>
    <p>Sa pagpamatuod, ako nagapirma sang akon ngalan sa sin inga adlaw, petsa @include('partials.registration.blank', ['name' => 'agreement_date', 'label' => "Petsa sang pagpirma", 'copy' => true, 'type' => 'date', 'print' => '______ sang ______________, ______', 'class' => 'rg-fill-date']).</p>
    <div class="rg-signatures">
        <div></div>
        <div class="rg-signature">
            @include('partials.registration.blank', ['name' => 'applicant_signature', 'label' => "Pirma: Aplikante/Mangunguma", 'placeholder' => 'Type full name', 'class' => 'rg-fill-line', 'copy' => true])
            <div class="rg-signature-role">Aplikante/Mangunguma</div>
        </div>
    </div>
    <p class="rg-paper-consent">Upod ang akon pahanugot:</p>
    <div class="rg-signatures">
        <div class="rg-signature">
            @include('partials.registration.blank', ['name' => 'spouse_signature', 'label' => "Pirma: Bana/Asawa", 'placeholder' => 'Type full name', 'class' => 'rg-fill-line'])
            <div class="rg-signature-role">Bana/Asawa</div>
        </div>
        <div class="rg-signature">
            @include('partials.registration.blank', ['name' => 'witness_signature', 'label' => "Pirma: Saksi/Tag-iya", 'placeholder' => 'Type full name', 'class' => 'rg-fill-line'])
            <div class="rg-signature-role">Saksi/Tag-iya</div>
        </div>
    </div>
</article>
