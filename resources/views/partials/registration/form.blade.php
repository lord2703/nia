{{--
    Two-step farmer registration form shared by public/register, admin/farmer-register and collector/farmer-register.
    $role: 'public' | 'admin' | 'collector'. Also $action, $areas, $next_receipt; staff pages add $next_farmer_id and
    $cancelUrl. The wording on each role's form matches its paper form, so the differences below are deliberate.
    Steps, required-field checks, draft, Back button and the [data-fill] details are run by js/shared/register-form.js;
    the look is css/shared/registration.css.
--}}
@php
    $staff     = $role !== 'public';
    $autoFor   = fn (string $token) => $staff ? 'off' : $token;
    $errorStep = $errors->any() && collect($errors->keys())->every(fn ($k) => $k === 'privacy_consent') ? '2' : '1';
    $areaOptions = $areas->mapWithKeys(fn ($a) => [
        $a->area_code => $a->area_code . ' — ' . $a->area_name . ($a->location ? ' (' . $a->location . ')' : ''),
    ])->all();
    $draftKey = ['public' => 'nia_reg_draft_public', 'admin' => 'nia_add_farmer_draft', 'collector' => 'nia_reg_draft_collector'][$role];
    $submitLabel = ['public' => 'Submit Registration', 'admin' => 'Save & Register', 'collector' => 'Submit for Review'][$role];
    $submitIcon  = ['public' => 'paper-plane', 'admin' => 'save', 'collector' => 'paper-plane'][$role];
@endphp

<nav class="rg-steps" aria-label="Registration steps">
    <ol class="rg-steps-list">
        <li class="rg-step" data-step-index="1">
            <span class="rg-step-num"><span class="rg-step-digit">1</span><i class="fas fa-check" aria-hidden="true"></i></span>
            <span class="rg-step-text"><span class="rg-step-kicker">Step 1</span><span class="rg-step-title">Aplikasyon sa Pagpamiembro</span></span>
        </li>
        <li class="rg-step-track" aria-hidden="true"><span></span></li>
        <li class="rg-step" data-step-index="2">
            <span class="rg-step-num"><span class="rg-step-digit">2</span></span>
            <span class="rg-step-text"><span class="rg-step-kicker">Step 2</span><span class="rg-step-title">Kasugtanan sa Pagpamiembro</span></span>
        </li>
    </ol>
</nav>

<form method="POST" action="{{ $action }}" id="regForm" class="rg-form" novalidate
      data-register-form data-draft-key="{{ $draftKey }}"
      data-has-errors="{{ $errors->any() ? '1' : '0' }}" data-error-step="{{ $errorStep }}">
    @csrf
    @unless($staff)
        {{-- Spam trap checked by FarmerRegistrationController::register(); hidden from people and screen readers. --}}
        <div class="rg-trap" aria-hidden="true">
            <label for="hm_website">Leave this field empty</label>
            <input type="text" id="hm_website" name="website" tabindex="-1" autocomplete="off" value="">
        </div>
    @endunless

    @if($errors->any())
    <div class="rg-alert" role="alert"><i class="fas fa-exclamation-circle" aria-hidden="true"></i><span>{{ $errors->first() }}</span></div>
    @endif
    <div class="rg-alert" data-reg-summary role="alert" hidden></div>

    {{-- ── Step 1: Aplikasyon sa Pagpamiembro ── --}}
    <div class="rg-stack" data-reg-step="1">

        <section class="rg-card rg-pledge">
            @if($staff)
            <header class="rg-doc-head">
                <div class="rg-doc-title">Aplikasyon sa Pagpamiembro</div>
                <div class="rg-doc-sub">Irrigators' Association, Inc.</div>
            </header>
            @endif
            <p>
                Ako buot magpasakop bilang katapo sang
                <strong class="rg-blank" data-fill="area">_______________</strong>
                Irrigators' Association, Inc. nagapasugot nga magtuman sing hugot sa mga regulasyon/polisa,
                Kasugtanan sa Pagpamiembro, Artikulo sang Pag-ulolupod, Kasuguan (By laws) kag mga pamat-od
                nga ginkasugtan sang bug-os nga katapo sang asosasyon.
            </p>
        </section>

        <section class="rg-card" aria-labelledby="rgSec1">
            <header class="rg-card-head">
                <span class="rg-card-icon"><i class="fas fa-user" aria-hidden="true"></i></span>
                <h2 class="rg-card-title" id="rgSec1">I. Personal Information</h2>
            </header>
            <div class="rg-grid rg-grid-2">
                @if($staff)
                    @include('partials.registration.field', ['name' => 'farmer_id', 'label' => 'FARMER ID', 'value' => $next_farmer_id, 'readonly' => true, 'required' => true])
                    @include('partials.registration.field', ['name' => 'name', 'label' => 'NGALAN SANG MANGUNGUMA (FULL NAME)', 'placeholder' => 'Juan Dela Cruz', 'required' => true])
                @else
                    @include('partials.registration.field', ['name' => 'name', 'label' => 'NGALAN SANG MANGUNGUMA (FULL NAME)', 'placeholder' => 'Juan Dela Cruz', 'required' => true, 'wide' => true, 'auto' => 'name'])
                @endif
                @include('partials.registration.field', ['name' => 'date_of_birth', 'label' => 'PETSA (DATE OF BIRTH)', 'type' => 'date', 'required' => true, 'auto' => $autoFor('bday')])
                @include('partials.registration.field', ['name' => 'birthplace', 'label' => 'DUOG NGA NATAWHAN (BIRTHPLACE)', 'placeholder' => 'Municipality, Province', 'required' => $staff])
                @include('partials.registration.select', ['name' => 'civil_status', 'label' => 'ESTADO (CIVIL STATUS)', 'options' => ['Single', 'Married', 'Widowed', 'Separated']])
                @include('partials.registration.field', ['name' => 'occupation', 'label' => 'TRABAHO (OCCUPATION)', 'placeholder' => 'Farmer'])
                @include('partials.registration.field', ['name' => 'age', 'label' => 'EDAD (AGE)', 'type' => 'number', 'placeholder' => '0'])
                @include('partials.registration.field', ['name' => 'education', 'label' => 'EDUKASYON (EDUCATION)', 'placeholder' => 'Elementary / High School / College'])
                @include('partials.registration.field', ['name' => 'spouse_name', 'label' => 'NGALAN SANG ASAWA (SPOUSE NAME)', 'placeholder' => 'Spouse full name'])
                @if($staff)
                    @include('partials.registration.field', ['name' => 'num_children', 'label' => 'PILA ANG KABATAAN (NO. OF CHILDREN)', 'type' => 'number', 'placeholder' => '0', 'min' => '0', 'max' => '999'])
                @else
                    @include('partials.registration.field', ['name' => 'num_children', 'label' => 'PILA ANG KABATAAN (NO. OF CHILDREN)', 'type' => 'number', 'placeholder' => '0'])
                @endif
                @include('partials.registration.field', ['name' => 'address', 'label' => 'PULOY-AN / ADDRESS', 'placeholder' => 'Complete address', 'required' => true, 'wide' => true, 'auto' => $autoFor('street-address')])
                @include('partials.registration.field', ['name' => 'contact', 'label' => 'CONTACT NUMBER', 'placeholder' => '09XXXXXXXXX', 'required' => true, 'type' => 'tel', 'digits' => true, 'auto' => $autoFor('tel')])
                @include('partials.registration.field', ['name' => 'email', 'label' => 'EMAIL ADDRESS', 'type' => 'email', 'placeholder' => $staff ? 'email@example.com' : 'yourname@gmail.com', 'auto' => $autoFor('email')])
            </div>
        </section>

        <section class="rg-card" aria-labelledby="rgSec2">
            <header class="rg-card-head">
                <span class="rg-card-icon"><i class="fas fa-seedling" aria-hidden="true"></i></span>
                <h2 class="rg-card-title" id="rgSec2">II. Farm Information</h2>
            </header>
            <div class="rg-grid rg-grid-3">
                @include('partials.registration.select', ['name' => 'irrigation_area', 'label' => 'IRRIGATION AREA', 'options' => $areaOptions, 'required' => true])
                @include('partials.registration.field', ['name' => 'farm_size', 'label' => 'FARM SIZE (HECTARES)', 'type' => 'number', 'placeholder' => '0.00', 'step' => '0.01'])
                @include('partials.registration.select', ['name' => 'crop_type', 'label' => 'CROP TYPE', 'options' => ['Rice', 'Corn', 'Vegetables', 'Mixed']])
            </div>
        </section>

        <section class="rg-card" aria-labelledby="rgSec3">
            <header class="rg-card-head">
                <span class="rg-card-icon"><i class="fas fa-file-signature" aria-hidden="true"></i></span>
                <h2 class="rg-card-title" id="rgSec3">III. Tenurial Status kag Membership Fee</h2>
            </header>

            @if($staff)
            <fieldset class="rg-fieldset">
                <legend class="rg-label">SAHI SANG PAGPANGUMA:</legend>
                <div class="rg-chips">
                    <label class="rg-chip"><input type="checkbox" name="sahi_aktwal" value="1" @checked(old('sahi_aktwal'))> <span>Aktwal nga nagapanguma</span></label>
                    <label class="rg-chip"><input type="checkbox" name="sahi_ginasuhulan" value="1" @checked(old('sahi_ginasuhulan'))> <span>May ginasuhulan</span></label>
                </div>
            </fieldset>
            @endif

            <fieldset class="rg-fieldset">
                <legend class="rg-label">TENURIAL STATUS:</legend>
                <div class="rg-chips">
                    @foreach(['Tag-iya', 'Agsador', 'Ariendador', 'Porsientador', 'Amortizing Owner'] as $ts)
                    <label class="rg-chip"><input type="checkbox" name="tenurial_status[]" value="{{ $ts }}" @checked(in_array($ts, (array) old('tenurial_status', []), true))> <span>{{ $ts }}</span></label>
                    @endforeach
                </div>
                <div class="rg-others">
                    <label for="tenurial_others" class="rg-others-label">{{ $staff ? 'Others (specify):' : 'Others:' }}</label>
                    <input type="text" id="tenurial_others" name="tenurial_others" value="{{ old('tenurial_others') }}" class="rg-input"
                        placeholder="{{ $staff ? 'Specify other...' : 'Specify...' }}" autocomplete="off">
                </div>
            </fieldset>

            <div class="rg-grid rg-grid-2">
                @include('partials.registration.field', ['name' => 'owner_name', 'label' => 'NGALAN SANG TAG-IYA (OWNER NAME)', 'placeholder' => 'Name of landowner'])
                @include('partials.registration.field', ['name' => 'owner_address', 'label' => $role === 'admin' ? 'ADDRESS SANG TAG-IYA (OWNER ADDRESS)' : 'ADDRESS SANG TAG-IYA', 'placeholder' => "Landowner's address"])
            </div>
            <div class="rg-grid {{ $role === 'admin' ? 'rg-grid-4' : 'rg-grid-3' }} rg-grid-gap-top">
                @include('partials.registration.field', ['name' => 'membership_fee_paid', 'label' => 'MEMBERSHIP FEE PAID (₱)', 'type' => 'number', 'placeholder' => '0.00', 'step' => '0.01'])
                @include('partials.registration.field', ['name' => 'receipt_no', 'label' => 'OFFICIAL RECEIPT NO.', 'value' => $next_receipt ?? 'C001', 'readonly' => true])
                @include('partials.registration.field', ['name' => 'date_of_payment', 'label' => 'DATE OF PAYMENT', 'type' => 'date'])
                @if($role === 'admin')
                    @include('partials.registration.select', ['name' => 'status', 'label' => 'STATUS', 'options' => ['Active', 'Inactive']])
                @endif
            </div>
            @if($role === 'public')
                <input type="hidden" name="status" value="Active">
            @endif

            @if($staff)
            <div class="rg-recommend">
                <strong>Ginrekomenda ni:</strong>
                <div class="rg-recommend-line"></div>
                <div class="rg-recommend-role">Chairman, Membership, Education and Training Committee</div>
            </div>
            <div class="rg-notice">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <span>
                    Ini nga aplikasyon gina-aprobahan sang Hunta Direkta sang
                    <strong data-fill="area">_______________</strong>
                    Irrigators' Association, Inc. sa ila miting nga ginhiwat sang
                    <strong>{{ \App\Helpers\DateHelper::now()->format('F d, Y') }}</strong>.
                </span>
            </div>
            @endif
        </section>
    </div>

    {{-- ── Step 2: Kasugtanan sa Pagpamiembro ── --}}
    <div class="rg-stack" data-reg-step="2">
        <section class="rg-card rg-card-flush">
            <div class="rg-paper-tools">
                <button type="button" class="rg-btn rg-btn-secondary" onclick="RegisterForm.print()"><i class="fas fa-print" aria-hidden="true"></i> Print</button>
            </div>
            @if($staff)
                @include('partials.registration.agreement-staff', [
                    'subtitle' => $role === 'admin' ? 'Barbaza Farmers Irrigators Association' : "Irrigators' Association, Inc.",
                    'areaFill' => $role === 'admin' ? 'area' : 'area_ia',
                ])
            @else
                @include('partials.registration.agreement-public')
            @endif
        </section>
        @include('partials.privacy-consent', ['staff' => $staff])
    </div>

    {{-- Stays at the bottom of the screen while scrolling (css/shared/registration.css). --}}
    <div class="rg-actions">
        <p class="rg-actions-note">
            <span data-reg-actions="1"><strong>Step 1 of 2</strong> · Fields marked <span class="rg-req">*</span> are required</span>
            <span data-reg-actions="2"><strong>Step 2 of 2</strong> · Read the agreement, then tick the box</span>
        </p>
        <div class="rg-actions-btns" data-reg-actions="1">
            @if($staff)
                <button type="button" class="rg-btn rg-btn-ghost" onclick="RegisterForm.cancel(@js($cancelUrl))"><i class="fas fa-times" aria-hidden="true"></i> Cancel</button>
            @endif
            <button type="button" class="rg-btn rg-btn-primary" onclick="RegisterForm.next()">Next <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
        </div>
        <div class="rg-actions-btns" data-reg-actions="2">
            <button type="button" class="rg-btn rg-btn-secondary" onclick="RegisterForm.back()"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back</button>
            @if($staff)
                <button type="button" class="rg-btn rg-btn-ghost" onclick="RegisterForm.cancel(@js($cancelUrl))"><i class="fas fa-times" aria-hidden="true"></i> Cancel</button>
            @endif
            <button type="submit" class="rg-btn rg-btn-primary"><i class="fas fa-{{ $submitIcon }}" aria-hidden="true"></i> {{ $submitLabel }}</button>
        </div>
    </div>
</form>
