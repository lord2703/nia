{{-- Register New Farmer page (Farmers → Add Farmer). Posts to Admin\FarmerController::store(). --}}
@extends('layouts.admin')
@section('title', 'Register Farmer')
@section('page_title', 'Register New Farmer')

@section('content')
<link rel="stylesheet" href="@asset('css/shared/registration.css')">

<div class="rg rg-staff" data-register-page data-step="1">
    <div class="rg-staff-head">
        <a href="{{ route('admin.farmers.index') }}" class="rg-back-pill" onclick="event.preventDefault(); RegisterForm.cancel(this.href)">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Farmers
        </a>
        <span class="rg-id-pill rg-id-pill-top">Farmer ID <strong>{{ $next_farmer_id }}</strong></span>
    </div>

    <div class="rg-layout">
        <div class="rg-main">
            @include('partials.registration.form', ['role' => 'admin', 'action' => route('admin.farmers.store'), 'cancelUrl' => route('admin.farmers.index')])
        </div>
        @include('partials.registration.aside-staff', ['role' => 'admin'])
    </div>
</div>
@endsection
