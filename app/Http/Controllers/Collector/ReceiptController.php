<?php
namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Collector\Concerns\FiltersContributions;
use App\Models\Contribution;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    use FiltersContributions;

    public function index(Request $request)
    {
        [$query, $filters] = $this->filteredQuery($request);
        $query->select('c.*', 'f.name as farmer_name', 'f.irrigation_area', 'f.contact as farmer_contact');

        $per_page     = 15;
        $total        = $query->count();
        $total_pages  = max(1, (int) ceil($total / $per_page));
        $current_page = min(max(1, $this->intInput($request, 'page', 1)), $total_pages);
        $offset       = ($current_page - 1) * $per_page;

        $receipts = $query->orderBy('c.created_at', 'desc')->orderBy('c.id', 'desc')
            ->offset($offset)
            ->limit($per_page)
            ->get();

        $total_receipts = Contribution::notVoided()->count();
        $paid_receipts  = Contribution::where('status', 'Paid')->count();
        $total_amount   = Contribution::where('status', 'Paid')->sum('amount');
        $overdue_count  = Contribution::where('status', 'Overdue')->count();
        $pending_count  = Contribution::where('status', 'Pending')->count();

        return view('collector.receipts', $filters + compact(
            'receipts', 'total_receipts', 'paid_receipts', 'total_amount',
            'overdue_count', 'pending_count', 'total', 'current_page', 'total_pages', 'per_page', 'offset'
        ));
    }
}
