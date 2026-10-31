{{--
    Required consent box on step 2 of the registration form (partials/registration/form.blade.php).
    Validated by FarmerHelper::registrationRules() ('privacy_consent' => accepted); register-form.js also stops
    the submit and marks the box when it is not ticked.
    $staff = true on the admin/collector forms, where staff encode a paper form the farmer signed.
--}}
<div class="rg-consent{{ $errors->has('privacy_consent') ? ' is-invalid' : '' }}">
    <label class="rg-consent-label">
        <input type="checkbox" name="privacy_consent" value="1" required {{ old('privacy_consent') ? 'checked' : '' }}
            class="rg-consent-box" aria-describedby="privacy_consent_err">
        <span>
            @if(!empty($staff))
                The farmer has read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Notice</a>
                and agreed, by signing the paper form, to BFIA collecting and using this information for membership and contribution records.
            @else
                I have read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Notice</a>
                and agree to BFIA collecting and using my information for membership and contribution records, as required by the Data Privacy Act of 2012 (RA 10173).
            @endif
        </span>
    </label>
    <p class="rg-field-error" id="privacy_consent_err">{{ $errors->first('privacy_consent') }}</p>
</div>
