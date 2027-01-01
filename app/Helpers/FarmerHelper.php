<?php
namespace App\Helpers;

use App\Models\Farmer;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FarmerHelper
{
    const CONTACT_RULES = ['required', 'string', 'regex:/^[0-9]+\z/', 'max:20'];

    // Columns shared by the farmers and pending_registrations tables that the
    // registration forms (admin, collector and public) fill in.
    const PROFILE_FIELDS = [
        'name', 'irrigation_area', 'contact', 'email', 'date_of_birth', 'address',
        'farm_size', 'crop_type', 'notes', 'civil_status', 'occupation', 'education',
        'spouse_name', 'num_children', 'birthplace', 'tenurial_status', 'position_in_ia',
        'owner_name', 'owner_address', 'membership_fee_paid', 'receipt_no', 'date_of_payment',
        'spouse_age', 'other_livelihood', 'sahi_aktwal', 'sahi_ginasuhulan', 'land_parcels',
        'association_name', 'applicant_signature', 'recommended_by', 'board_meeting_date',
        'agreement_date', 'agreement_town', 'irrigation_system', 'spouse_signature', 'witness_signature',
    ];

    // Rows in the paper form's land table.
    const LAND_ROWS = 4;

    const LAND_COLUMNS = ['ia_name', 'sector_no', 'turnout_no', 'lot_no', 'area', 'irrigated', 'not_irrigated', 'reason'];

    // Next F### id. Pending registrations are included because they already
    // reserve their id before an admin approves them into the farmers table.
    public static function nextFarmerId(): string
    {
        $max = 0;
        foreach ([Farmer::pluck('farmer_id'), PendingRegistration::pluck('farmer_id')] as $ids) {
            foreach ($ids as $id) {
                if (preg_match('/^F(\d+)$/', (string) $id, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }
        }

        return 'F' . str_pad($max + 1, 3, '0', STR_PAD_LEFT);
    }

    // The lock makes two forms
    // submitted at the same moment wait for each other, so they never get the same F### id.
    public static function createWithNextFarmerId(callable $create)
    {
        return Cache::lock('next-farmer-id', 10)->block(5, fn() => $create(self::nextFarmerId()));
    }

    // Base rules for a farmer's details, shared with the CSV import (App\Imports\FarmerImport), where old
    // records may be missing some details. The registration forms use formRules() below.
    public static function registrationRules(): array
    {
        return [
            'name'                => ['required', 'string', 'max:100'],
            'irrigation_area'     => ['required', 'string', 'exists:irrigation_areas,area_code'],
            'contact'             => self::CONTACT_RULES,
            'email'               => ['nullable', 'email', 'max:100'],
            'date_of_birth'       => ['nullable', 'date', 'before:today'],
            'address'             => ['nullable', 'string'],
            'farm_size'           => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'crop_type'           => ['nullable', 'in:Rice,Corn,Vegetables,Mixed'],
            'civil_status'        => ['nullable', 'string', 'max:20'],
            'occupation'          => ['nullable', 'string', 'max:100'],
            'education'           => ['nullable', 'string', 'max:100'],
            'spouse_name'         => ['nullable', 'string', 'max:100'],
            'num_children'        => ['nullable', 'integer', 'min:0', 'max:999'],
            'birthplace'          => ['nullable', 'string', 'max:150'],
            // The ticked options plus "Others" are stored as one comma list in a 50-character column.
            'tenurial_status'     => ['nullable', 'array', function ($attribute, $value, $fail) {
                $combined = implode(', ', array_filter(array_merge((array) $value, [request('tenurial_others')])));
                if (strlen($combined) > 50) {
                    $fail('Too many tenurial statuses selected. Please choose only the ones that apply.');
                }
            }],
            'tenurial_status.*'   => ['string', 'max:50'],
            'tenurial_others'     => ['nullable', 'string', 'max:50'],
            'position_in_ia'      => ['nullable', 'string', 'max:100'],
            'spouse_age'          => ['nullable', 'integer', 'min:0', 'max:150'],
            'other_livelihood'    => ['nullable', 'string', 'max:150'],
            'sahi_aktwal'         => ['nullable', 'boolean'],
            'sahi_ginasuhulan'    => ['nullable', 'boolean'],
            ...self::landRules(),
            ...self::applicationRules(),
            'owner_name'          => ['nullable', 'string', 'max:100'],
            'owner_address'       => ['nullable', 'string', 'max:200'],
            'membership_fee_paid' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'receipt_no'          => ['nullable', 'string', 'max:50'],
            'date_of_payment'     => ['nullable', 'date'],
            // RA 10173 needs consent before the data is stored.
            'privacy_consent'     => ['accepted'],
        ];
    }

    // The blanks in the wording of the paper application and agreement.
    public static function applicationRules(): array
    {
        return [
            'association_name'    => ['nullable', 'string', 'max:100'],
            'applicant_signature' => ['nullable', 'string', 'max:100'],
            'recommended_by'      => ['nullable', 'string', 'max:100'],
            'board_meeting_date'  => ['nullable', 'date'],
            'agreement_date'      => ['nullable', 'date'],
            'agreement_town'      => ['nullable', 'string', 'max:100'],
            'irrigation_system'   => ['nullable', 'string', 'max:100'],
            'spouse_signature'    => ['nullable', 'string', 'max:100'],
            'witness_signature'   => ['nullable', 'string', 'max:100'],
        ];
    }

    public static function landRules(): array
    {
        $size = ['nullable', 'numeric', 'min:0', 'max:99999.99'];

        return [
            'land_parcels'                 => ['nullable', 'array', 'max:' . self::LAND_ROWS],
            'land_parcels.*'               => ['array'],
            'land_parcels.*.ia_name'       => ['nullable', 'string', 'max:100'],
            'land_parcels.*.sector_no'     => ['nullable', 'string', 'max:50'],
            'land_parcels.*.turnout_no'    => ['nullable', 'string', 'max:50'],
            'land_parcels.*.lot_no'        => ['nullable', 'string', 'max:50'],
            'land_parcels.*.area'          => $size,
            'land_parcels.*.irrigated'     => [...$size, function ($attribute, $value, $fail) {
                $area = request(str_replace('.irrigated', '.area', $attribute));
                if (is_numeric($area) && is_numeric($value) && (float) $value > (float) $area) {
                    $fail('The irrigated size cannot be larger than the size of the lot.');
                }
            }],
            'land_parcels.*.not_irrigated' => $size,
            'land_parcels.*.reason'        => ['nullable', 'string', 'max:200'],
        ];
    }

    // Keeps the table's known columns and drops rows left empty; null when nothing was filled in.
    // The size that can't be irrigated is always the lot's size minus the irrigated size, when both are given.
    public static function landParcels($rows): ?array
    {
        $kept = [];
        foreach ((array) $rows as $row) {
            $clean = [];
            foreach (self::LAND_COLUMNS as $column) {
                $value = trim((string) ($row[$column] ?? ''));
                if ($value !== '') {
                    $clean[$column] = $value;
                }
            }
            if (is_numeric($clean['area'] ?? null) && is_numeric($clean['irrigated'] ?? null)) {
                $clean['not_irrigated'] = (string) max(0, round((float) $clean['area'] - (float) $clean['irrigated'], 2));
            }
            if ($clean) {
                $kept[] = $clean;
            }
        }

        return $kept ?: null;
    }

    // Rules for the registration forms: the fields they mark as required.
    // $staff = the admin and collector forms, which also require the birthplace from the paper form.
    public static function formRules(bool $staff = false): array
    {
        $rules = self::registrationRules();
        $rules['date_of_birth'] = ['required', 'date', 'before:today'];
        $rules['address'] = ['required', 'string'];
        if ($staff) {
            $rules['birthplace'] = ['required', 'string', 'max:150'];
        }

        return $rules;
    }

    public static function registrationMessages(): array
    {
        return [
            'privacy_consent.accepted' => 'Please tick the box to agree to the Privacy Notice before submitting.',
            'contact.regex' => 'The contact number must contain numbers only.',
            'land_parcels.*.*.numeric' => 'The land sizes must be numbers.',
            'land_parcels.*.*.min' => 'The land sizes cannot be negative.',
            'land_parcels.*.*.max' => 'A land size or text in the table is too long.',
        ];
    }

    // Maps a submitted registration form onto farmer/pending_registration columns.
    // The tenurial checkboxes plus the "Others" text box are stored as one comma list.
    public static function profileFromRequest(Request $request): array
    {
        $data = [];
        foreach (self::PROFILE_FIELDS as $field) {
            $value = $request->input($field);
            $data[$field] = ($value === '' || $value === null) ? null : $value;
        }

        $tenurial = array_filter((array) $request->input('tenurial_status', []));
        if ($request->filled('tenurial_others')) {
            $tenurial[] = $request->input('tenurial_others');
        }
        $data['tenurial_status']    = $tenurial ? implode(', ', $tenurial) : null;
        $data['num_children']       = $request->filled('num_children') ? (int) $request->input('num_children') : null;
        $data['sahi_aktwal']        = $request->boolean('sahi_aktwal');
        $data['sahi_ginasuhulan']   = $request->boolean('sahi_ginasuhulan');
        $data['land_parcels']       = self::landParcels($request->input('land_parcels'));

        // The table's total stands in when the Farm Size box was left empty.
        if ($data['farm_size'] === null && $data['land_parcels']) {
            $total = array_sum(array_map(fn ($row) => (float) ($row['area'] ?? 0), $data['land_parcels']));
            $data['farm_size'] = $total > 0 ? $total : null;
        }

        // A receipt number is only used up by a payment. Always decided here, never taken from the form.
        $data['receipt_no'] = (float) ($data['membership_fee_paid'] ?? 0) > 0 ? ReceiptHelper::peekNext() : null;
        $data['privacy_consent_at'] = now();

        return $data;
    }

    // Farmer row created when an admin approves a pending registration
    // (Admin\FarmerController approve() and editHistory()).
    public static function farmerFromRegistration(PendingRegistration $reg): array
    {
        $data = ['farmer_id' => $reg->farmer_id];
        foreach (self::PROFILE_FIELDS as $field) {
            $data[$field] = $reg->{$field} === '' ? null : $reg->{$field};
        }

        return $data + [
            'privacy_consent_at' => $reg->privacy_consent_at,
            'status'             => $reg->status ?: 'Active',
            'membership_status'  => self::membershipStatus($reg->membership_fee_paid),
            'total_paid'         => 0,
        ];
    }

    // Paid once any fee is recorded; CheckMembershipOverdue moves Pending to Overdue later.
    public static function membershipStatus($feePaid): string
    {
        return (float) $feePaid > 0 ? 'Paid' : 'Pending';
    }

    // Adds the one-time membership fee to the farmer's total_paid and retires its
    // receipt number, so ReceiptHelper never hands that C### out again.
    public static function applyMembershipFee(string $farmerId, $amount, ?string $receiptNo): void
    {
        ReceiptHelper::retire($receiptNo);

        if ((float) $amount > 0) {
            Farmer::where('farmer_id', $farmerId)->increment('total_paid', (float) $amount);
        }
    }
}
