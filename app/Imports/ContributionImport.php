<?php

namespace App\Imports;

use App\Helpers\InvoiceHelper;
use App\Helpers\ReceiptHelper;
use App\Models\Contribution;
use App\Observers\ContributionObserver;
use Illuminate\Support\Carbon;

// Contributions page → Import CSV. Past payments from the old records; import the farmers first.
class ContributionImport extends CsvImport
{
    public static function columns(): array
    {
        return ['receipt_no', 'farmer_id', 'contribution_date', 'amount', 'status',
                'invoice_no', 'payment_method', 'cropping_season', 'remarks'];
    }

    // Same rules as the Add Contribution form (Admin\ContributionController::store).
    protected function rules(): array
    {
        return [
            'receipt_no'        => ['required', 'string', 'max:20', 'unique:contributions,receipt_no'],
            'farmer_id'         => ['required', 'exists:farmers,farmer_id'],
            'contribution_date' => ['required', 'date'],
            'amount'            => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'status'            => ['required', 'in:Paid,Pending,Overdue'],
            'invoice_no'        => ['nullable', 'string', 'max:20', 'unique:contributions,invoice_no'],
            'payment_method'    => ['nullable', 'in:Cash,GCash'],
            'cropping_season'   => ['nullable', 'string', 'max:50'],
            'remarks'           => ['nullable', 'string'],
        ];
    }

    private array $seen = [];

    protected function checkRow(array $row, int $line): ?string
    {
        foreach (['receipt_no' => 'Receipt', 'invoice_no' => 'Invoice'] as $column => $label) {
            $value = $row[$column] ?? null;
            if (!$value) {
                continue;
            }
            if (isset($this->seen[$column][$value])) {
                return "{$label} {$value} is also used on row {$this->seen[$column][$value]}.";
            }
            $this->seen[$column][$value] = $line;
        }

        return null;
    }

    protected function save(array $rows, ?int $adminId): void
    {
        // Old payments must not email every farmer "Payment Received"; total_paid is still updated by the observer.
        ContributionObserver::$muteEmails = true;
        try {
            foreach ($rows as $row) {
                $row['contribution_date'] = Carbon::parse($row['contribution_date'])->toDateString();
                Contribution::create($row + ['recorded_by' => $adminId]);
                ReceiptHelper::retire($row['receipt_no']);
                InvoiceHelper::retire($row['invoice_no'] ?? null);
            }
        } finally {
            ContributionObserver::$muteEmails = false;
        }
    }
}
