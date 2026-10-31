<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Concerns\TopbarSearch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// Collector topbar search: a farmer opens their payments (or Record Payment with them picked),
// a receipt opens Contributions filtered to it.
class SearchController extends Controller
{
    use TopbarSearch;

    public function index(Request $request)
    {
        $q = $this->searchTerm($request);
        if ($q === null) {
            return $this->searchResponse([], null);
        }

        $farmers = $this->searchFarmers($q)->map(fn ($f) => $this->farmerItem(
            $f,
            route('collector.contributions.index', ['search' => $f->farmer_id]),
            ['label' => 'Record', 'icon' => 'plus', 'title' => 'Record a payment for ' . $f->name,
             'url' => route('collector.record.index', ['farmer_id' => $f->farmer_id])]
        ));

        $receipts = $this->searchReceipts($q)->map(fn ($r) => $this->receiptItem(
            $r, route('collector.contributions.index', ['search' => $r->receipt_no])
        ));

        return $this->searchResponse([
            ['label' => 'Farmers', 'items' => $farmers->all()],
            ['label' => 'Receipts', 'items' => $receipts->all()],
        ], ['label' => 'See all contributions matching "' . $q . '"', 'url' => route('collector.contributions.index', ['search' => $q])]);
    }
}
