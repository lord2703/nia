<?php
namespace App\Helpers;

use App\Models\Contribution;
use App\Models\SystemSetting;

class InvoiceHelper
{
    // system_settings key holding the highest invoice number ever used (same idea as ReceiptHelper).
    const FLOOR_KEY = 'invoice_seq_floor';

    // Highest invoice number in contributions.invoice_no, or the stored floor if higher.
    public static function highestIssued(): int
    {
        $max = (int) SystemSetting::get(self::FLOOR_KEY, 0);

        foreach (Contribution::whereNotNull('invoice_no')->pluck('invoice_no') as $inv) {
            if (preg_match('/(\d{5,})/', $inv, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $max;
    }

    // Read-only preview for the Add Contribution / Record Payment forms.
    public static function peekNext(): string
    {
        return self::format(self::highestIssued() + 1);
    }

    // Called after a contribution is saved so the invoice number is never reissued.
    public static function retire(?string $invoiceNo): void
    {
        if (!$invoiceNo || !preg_match('/(\d{5,})/', $invoiceNo, $m)) {
            return;
        }

        $num   = (int) $m[1];
        $floor = (int) SystemSetting::get(self::FLOOR_KEY, 0);

        if ($num > $floor) {
            SystemSetting::set(self::FLOOR_KEY, (string) $num);
        }
    }

    // 7-digit zero-padded serial, printed on the receipt as "Invoice No. 0022140".
    public static function format(int $num): string
    {
        return str_pad($num, 7, '0', STR_PAD_LEFT);
    }
}
