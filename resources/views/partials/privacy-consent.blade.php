{{--
    Required consent box at the end of the registration forms (public/index, admin/farmers, collector/farmers).
    Validated by FarmerHelper::registrationRules() ('privacy_consent' => accepted).
    $staff = true on the admin/collector forms, where staff encode a paper form the farmer signed.
--}}
<div style="margin-top:14px;padding:12px 14px;border:1px solid #bbf7d0;background:#f0fdf4;border-radius:10px;font-size:12.5px;line-height:1.6;color:#14532d;">
    <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer;">
        <input type="checkbox" name="privacy_consent" value="1" required {{ old('privacy_consent') ? 'checked' : '' }}
            style="width:18px;height:18px;flex-shrink:0;margin-top:2px;accent-color:#16a34a;">
        <span>
            @if(!empty($staff))
                The farmer has read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener" style="color:#15803d;font-weight:700;">Privacy Notice</a>
                and agreed, by signing the paper form, to BFIA collecting and using this information for membership and contribution records.
            @else
                I have read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener" style="color:#15803d;font-weight:700;">Privacy Notice</a>
                and agree to BFIA collecting and using my information for membership and contribution records, as required by the Data Privacy Act of 2012 (RA 10173).
            @endif
        </span>
    </label>
</div>
