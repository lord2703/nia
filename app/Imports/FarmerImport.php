<?php

namespace App\Imports;

use App\Helpers\FarmerHelper;
use App\Models\Farmer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

// Farmers page → Import CSV. Brings in members from the old Excel sheets or paper records.
class FarmerImport extends CsvImport
{
    public array $created = [];

    // name, irrigation_area and contact are required; the rest may be left blank.
    public static function columns(): array
    {
        return array_merge(['farmer_id'], array_values(array_diff(FarmerHelper::PROFILE_FIELDS, ['land_parcels'])), ['status']);
    }

    protected function rules(): array
    {
        $rules = FarmerHelper::registrationRules();
        unset($rules['tenurial_status.*'], $rules['tenurial_others'], $rules['privacy_consent']);

        return [
            'farmer_id'       => ['nullable', 'regex:/^F\d{3,}$/', 'unique:farmers,farmer_id', 'unique:pending_registrations,farmer_id'],
            'tenurial_status' => ['nullable', 'string', 'max:50'],
            'notes'           => ['nullable', 'string'],
            'status'          => ['nullable', 'in:Active,Inactive'],
        ] + $rules;
    }

    protected function messages(): array
    {
        return FarmerHelper::registrationMessages();
    }

    private array $seenIds   = [];
    private array $seenNames = [];

    protected function checkRow(array $row, int $line): ?string
    {
        if ($row['farmer_id'] ?? null) {
            if (isset($this->seenIds[$row['farmer_id']])) {
                return "Farmer ID {$row['farmer_id']} is also used on row {$this->seenIds[$row['farmer_id']]}.";
            }
            $this->seenIds[$row['farmer_id']] = $line;
        }

        // Same name in the same irrigation area is almost always the same person entered twice.
        $key = Str::lower(trim($row['name'])) . '|' . $row['irrigation_area'];
        if (isset($this->seenNames[$key])) {
            return "{$row['name']} ({$row['irrigation_area']}) is also on row {$this->seenNames[$key]}.";
        }
        $this->seenNames[$key] = $line;

        $existing = Farmer::where('irrigation_area', $row['irrigation_area'])
            ->whereRaw('LOWER(TRIM(name)) = ?', [Str::lower(trim($row['name']))])
            ->value('farmer_id');
        if ($existing) {
            return "{$row['name']} is already registered in {$row['irrigation_area']} as {$existing}.";
        }

        return null;
    }

    // Same lock as the registration forms, so a form submitted during the import can't take an ID twice.
    protected function withLock(callable $save): void
    {
        Cache::lock('next-farmer-id', 60)->block(10, $save);
    }

    protected function save(array $rows, ?int $adminId): void
    {
        // Rows that bring their own Farmer ID go first, so a new ID handed out below never takes one of theirs.
        uasort($rows, fn($a, $b) => (int) empty($a['farmer_id']) <=> (int) empty($b['farmer_id']));

        foreach ($rows as $row) {
            $profile = [];
            foreach (FarmerHelper::PROFILE_FIELDS as $field) {
                $profile[$field] = $row[$field] ?? null;
            }
            foreach (['date_of_birth', 'date_of_payment', 'board_meeting_date', 'agreement_date'] as $date) {
                if ($profile[$date]) {
                    $profile[$date] = Carbon::parse($profile[$date])->toDateString();
                }
            }

            $farmer = Farmer::create($profile + [
                'farmer_id'         => $row['farmer_id'] ?? FarmerHelper::nextFarmerId(),
                'status'            => $row['status'] ?? 'Active',
                'membership_status' => FarmerHelper::membershipStatus($profile['membership_fee_paid']),
                'total_paid'        => 0,
            ]);

            FarmerHelper::applyMembershipFee($farmer->farmer_id, $profile['membership_fee_paid'], $profile['receipt_no']);
            $this->created[] = $farmer->farmer_id;
        }
    }
}
