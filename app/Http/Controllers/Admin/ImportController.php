<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\AuditHelper;
use App\Http\Controllers\Controller;
use App\Imports\ContributionImport;
use App\Imports\CsvImport;
use App\Imports\FarmerImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

// "Import CSV" on the admin Farmers and Contributions pages (partials/import-dialog.blade.php).
// "Check File" only validates; "Import" saves when every row is valid.
class ImportController extends Controller
{
    const TYPES = [
        'farmers'       => ['class' => FarmerImport::class,       'route' => 'admin.farmers.index',       'label' => 'farmer'],
        'contributions' => ['class' => ContributionImport::class, 'route' => 'admin.contributions.index', 'label' => 'contribution'],
    ];

    public function store(Request $request, string $type)
    {
        $config = self::TYPES[$type] ?? abort(404);
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'mode' => ['required', 'in:check,import'],
        ], ['file.mimes' => 'Please choose a .csv file. In Excel use File → Save As → CSV UTF-8.']);

        /** @var CsvImport $importer */
        $importer = new $config['class']();
        $file     = $request->file('file');

        if ($request->input('mode') === 'check') {
            $ok = $importer->check($file) !== null;
            $message = $ok ? "The file looks good: {$importer->rowCount} {$config['label']}(s) ready to import. Nothing was saved yet." : null;
        } else {
            $ok = $importer->import($file, Session::get('admin_id'));
            $message = $ok ? "Imported {$importer->rowCount} {$config['label']}(s)." : null;
            if ($ok) {
                AuditHelper::log('Import CSV', ucfirst($type),
                    "Imported {$importer->rowCount} {$config['label']}(s) from {$file->getClientOriginalName()}.",
                    Session::get('admin_id'));
            }
        }

        return redirect()->route($config['route'])->with('import_result', [
            'ok'      => $ok,
            'message' => $message ?? 'Nothing was imported. Fix the problems below in the file, then try again.',
            'errors'  => $importer->errors,
        ]);
    }

    // Header-only CSV for the "Download template" link.
    public function template(string $type)
    {
        $config = self::TYPES[$type] ?? abort(404);
        $csv = "\xEF\xBB\xBF" . implode(',', $config['class']::columns()) . "\r\n";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"bfia_{$type}_import_template.csv\"",
        ]);
    }
}
