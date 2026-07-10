<?php
namespace App\Helpers;

use App\Models\Contribution;
use App\Models\Farmer;
use App\Models\PendingRegistration;
use App\Models\SystemSetting;

class ReceiptHelper
{
    // Persisted in system_settings. This floor only ever moves forward —
    // once a C### number is retired, it can never be handed out again,
    // even if the record that used it is later deleted.
    const FLOOR_KEY = 'receipt_seq_floor';

    /**
     * The highest C### number ever retired or currently in use anywhere
     * (contributions, farmers, pending_registrations). Deleted rows no
     * longer contribute to this once their number has been retired, but
     * the persisted floor still remembers them.
     */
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

    /**
     * The number that would be assigned right now if a receipt were
     * issued this instant. Read-only — safe to call on every page load
     * (e.g. to pre-fill an "Add" form) without burning the number.
     */
    public static function peekNext(): string
    {
        return self::format(self::highestIssued() + 1);
    }

    /**
     * Call this once a receipt number has actually been saved (farmer
     * registered, contribution created) so the floor advances past it.
     * This is what guarantees a used number is never reissued after the
     * record that used it gets deleted.
     */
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