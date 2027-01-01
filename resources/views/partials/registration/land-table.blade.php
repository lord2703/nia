{{-- "Listahan sang duta nga gina-uma" from the paper form. register-form.js adds up the totals and works out the
     not-irrigated size (FarmerHelper::landParcels() does the same when saving). --}}
<link rel="stylesheet" href="@asset('css/shared/land-table.css')">
@php
    $landText = ['ia_name' => 100, 'sector_no' => 50, 'turnout_no' => 50, 'lot_no' => 50];
    $landSizes = ['area', 'irrigated', 'not_irrigated'];
    $landError = collect($errors->keys())->first(fn ($key) => str_starts_with($key, 'land_parcels'));
@endphp
<div class="parcel-table-title" id="landTableTitle">Listahan sang duta nga gina-uma:</div>
<div class="parcel-table-wrap">
    <table class="parcel-table" data-land-table aria-labelledby="landTableTitle">
        <thead>
            <tr>
                <th scope="col">Ngalan sang IA</th>
                <th scope="col">TSAG/ Sector No.</th>
                <th scope="col">Turn-out No. nga Ginakuhaan sang Tubig</th>
                <th scope="col">Lot No.</th>
                <th scope="col">Kalaparon sang lote</th>
                <th scope="col">Kalaparon sang lote nga mairigahan</th>
                <th scope="col">Kalaparon sang lote nga indi mairigahan</th>
                <th scope="col">Rason ngaa indi mairigahan</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < \App\Helpers\FarmerHelper::LAND_ROWS; $i++)
            <tr>
                @foreach($landText as $key => $max)
                <td><input type="text" name="land_parcels[{{ $i }}][{{ $key }}]" value="{{ old("land_parcels.$i.$key") }}" maxlength="{{ $max }}" autocomplete="off" aria-label="{{ $key }} {{ $i + 1 }}"></td>
                @endforeach
                @foreach($landSizes as $key)
                <td><input type="number" step="0.01" min="0" name="land_parcels[{{ $i }}][{{ $key }}]" value="{{ old("land_parcels.$i.$key") }}" data-land-size="{{ $key }}" @if($key === 'not_irrigated') readonly tabindex="-1" title="Kalaparon sang lote minus ang mairigahan" @endif autocomplete="off" aria-label="{{ $key }} {{ $i + 1 }}"></td>
                @endforeach
                <td><input type="text" name="land_parcels[{{ $i }}][reason]" value="{{ old("land_parcels.$i.reason") }}" maxlength="200" autocomplete="off" aria-label="reason {{ $i + 1 }}"></td>
            </tr>
            @endfor
        </tbody>
        <tfoot>
            <tr>
                <th scope="row" colspan="4">Total</th>
                @foreach($landSizes as $key)
                <td data-land-total="{{ $key }}"></td>
                @endforeach
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
<p class="parcel-table-error" data-land-error role="alert" hidden></p>
@if($landError)
<p class="parcel-table-error">{{ $errors->first($landError) }}</p>
@endif
