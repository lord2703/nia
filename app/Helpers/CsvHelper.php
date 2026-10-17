<?php
namespace App\Helpers;

// Used by every CSV the system writes (ReportBuilder::csv, Admin\AuditController::export,
// Collector\ContributionController::export). A cell that starts with = + - @ (or a tab/return) is
// run as a formula when the file is opened in Excel, so a farmer name like "=HYPERLINK(...)"
// could do harm. Such cells get a leading apostrophe, which Excel shows as plain text.
class CsvHelper
{
    public static function row(array $cells): array
    {
        return array_map([self::class, 'cell'], $cells);
    }

    public static function cell($value)
    {
        if (!is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
}
