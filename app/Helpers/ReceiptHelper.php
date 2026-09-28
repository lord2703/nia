<?php
namespace App\Helpers;

use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Models\SystemSetting;

class ReceiptHelper
{
    // system_settings key holding the highest C### number ever used.
    // It only moves forward, so a number stays retired after its record is deleted.
    const FLOOR_KEY = 'receipt_seq_floor';

    // Highest C### number in use across contributions, farmers and
    // pending_registrations, or the stored floor if that is higher.
    public static function highestIssued(): int
    {
        $max = (int) SystemSetting::get(self::FLOOR_KEY, 0);

        foreach ([
            Contribution::pluck('receipt_no'),
            Farmer::pluck('receipt_no'),
            PendingRegistration::pluck('receipt_no'),
        ] as $column) {
            foreach ($column as $r) {
                if ($r && preg_match('/C(\d{3,})/', $r, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }
        }

        return $max;
    }

    // Read-only preview used to pre-fill the receipt field on the
    // registration and payment forms; it does not reserve the number.
    public static function peekNext(): string
    {
        return self::format(self::highestIssued() + 1);
    }

    // Called after a receipt number is saved (contribution recorded or farmer
    // registered) so the floor moves past it.
    public static function retire(?string $receiptNo): void
    {
        if (!$receiptNo || !preg_match('/C(\d{3,})/', $receiptNo, $m)) {
            return;
        }

        $num   = (int) $m[1];
        $floor = (int) SystemSetting::get(self::FLOOR_KEY, 0);

        if ($num > $floor) {
            SystemSetting::set(self::FLOOR_KEY, (string) $num);
        }
    }

    public static function format(int $num): string
    {
        return 'C' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
}
