<?php

namespace App\Imports;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

// Base for FarmerImport and ContributionImport (Admin\ImportController). Reads a CSV saved from Excel,
// checks every row first, and saves either all rows or none, so a half-imported file never happens.
abstract class CsvImport
{
    const MAX_ROWS = 5000;

    /** @var array<int, string> "Row 5: The amount field must be a number." */
    public array $errors = [];
    public int $rowCount = 0;

    // Column names for the template file, in order; the first ones are required.
    abstract public static function columns(): array;

    // Laravel validation rules for one row.
    abstract protected function rules(): array;

    protected function messages(): array
    {
        return [];
    }

    // Extra checks that need other rows or the database; return an error message or null.
    abstract protected function checkRow(array $row, int $line): ?string;

    // Saves the already-checked rows; runs inside a transaction.
    abstract protected function save(array $rows, ?int $adminId): void;

    // Parses and checks the file. Returns the rows when everything is valid, otherwise null with $errors filled.
    public function check(UploadedFile $file): ?array
    {
        $rows = $this->read($file->getRealPath());
        if ($rows === null) {
            return null;
        }

        foreach ($rows as $line => $row) {
            $validator = Validator::make($row, $this->rules(), $this->messages());
            foreach ($validator->errors()->all() as $message) {
                $this->errors[] = "Row {$line}: {$message}";
            }
            if ($validator->passes() && ($message = $this->checkRow($row, $line))) {
                $this->errors[] = "Row {$line}: {$message}";
            }
            if (count($this->errors) >= 50) {
                $this->errors[] = 'Stopped after 50 problems. Fix these and check the file again.';
                break;
            }
        }

        return $this->errors ? null : $rows;
    }

    public function import(UploadedFile $file, ?int $adminId): bool
    {
        $rows = $this->check($file);
        if ($rows === null) {
            return false;
        }

        $this->withLock(fn() => DB::transaction(fn() => $this->save($rows, $adminId)));
        return true;
    }

    // FarmerImport holds the farmer-ID lock around the whole save.
    protected function withLock(callable $save): void
    {
        $save();
    }

    // Row arrays keyed by column name, indexed by their line number in the file (header = line 1).
    private function read(string $path): ?array
    {
        $handle = fopen($path, 'r');
        if (!$handle) {
            $this->errors[] = 'The file could not be opened.';
            return null;
        }

        $header = fgetcsv($handle, null, ',', '"', '');
        if (!$header) {
            fclose($handle);
            $this->errors[] = 'The file is empty.';
            return null;
        }

        $header = array_map(fn($h) => $this->normalizeHeader((string) $h), $header);
        $known  = static::columns();
        $unknown = array_diff(array_filter($header), $known);
        if ($unknown) {
            $this->errors[] = 'Unknown column(s): ' . implode(', ', $unknown) . '. Use the column names from the template.';
        }
        $missing = array_diff($this->requiredColumns(), $header);
        if ($missing) {
            $this->errors[] = 'Missing required column(s): ' . implode(', ', $missing) . '.';
        }
        if ($this->errors) {
            fclose($handle);
            return null;
        }

        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $line++;
            if (count(array_filter($cells, fn($c) => trim((string) $c) !== '')) === 0) {
                continue; // blank line, common at the end of Excel exports
            }
            $row = [];
            foreach ($header as $i => $column) {
                if ($column !== '') {
                    $value = trim((string) ($cells[$i] ?? ''));
                    $row[$column] = $value === '' ? null : $value;
                }
            }
            $rows[$line] = $row;
            if (count($rows) > self::MAX_ROWS) {
                fclose($handle);
                $this->errors[] = 'The file has more than ' . self::MAX_ROWS . ' rows. Split it into smaller files.';
                return null;
            }
        }
        fclose($handle);

        if (!$rows) {
            $this->errors[] = 'The file has a header row but no records.';
            return null;
        }

        $this->rowCount = count($rows);
        return $rows;
    }

    // "Farmer ID" / "farmer id" / "FARMER_ID" all become farmer_id; Excel's UTF-8 BOM is dropped.
    private function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))), '_');
    }

    protected function requiredColumns(): array
    {
        return array_keys(array_filter($this->rules(), fn($r) => in_array('required', (array) $r, true)));
    }
}
