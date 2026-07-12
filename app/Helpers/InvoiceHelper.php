<?php
namespace App\Helpers;

use App\Models\Contribution;
use App\Models\SystemSetting;

class InvoiceHelper
{
    // Same pattern as ReceiptHelper::FLOOR_KEY — persisted in
    // system_settings, only ever moves forward.
    const FLOOR_KEY = 'invoice_seq_floor';

    /**
     * The highest invoice number ever retired or currently in use.
     */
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

    /**
     * Read-only — safe to call on every page load without burning the
     * number (e.g. to pre-fill an "Add Contribution" form preview).
     */
    public static function peekNext(): string
    {
        return self::format(self::highestIssued() + 1);
    }

    /**
     * Call once an invoice number has actually been saved, so the floor
     * advances past it and it can never be reissued.
     */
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

    // 7 digits, zero-padded — matches the sample receipt's "0022140" format.
    public static function format(int $num): string
    {
        return str_pad($num, 7, '0', STR_PAD_LEFT);
    }
}