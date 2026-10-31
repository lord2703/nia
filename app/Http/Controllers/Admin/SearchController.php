<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\TopbarSearch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

// Admin topbar search: a farmer opens Farmers filtered to them (or their payments), an application
// waiting for review opens Pending Registrations, a receipt opens Contributions filtered to it.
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
            route('admin.farmers.index', ['search' => $f->farmer_id]),
            ['label' => 'Payments', 'icon' => 'receipt', 'title' => 'Payments of ' . $f->name,
             'url' => route('admin.contributions.index', ['search' => $f->farmer_id])],
            true
        ));

        $pending = $this->searchPendingRegistrations($q)->map(fn ($p) => [
            'kind'  => 'pending',
            'title' => $p->name,
            'sub'   => $p->farmer_id . ' · ' . ($p->irrigation_area ?: 'No area'),
            'flag'  => 'Awaiting review',
            'url'   => route('admin.farmers.index', ['tab' => 'pending']),
        ]);

        $receipts = $this->searchReceipts($q)->map(fn ($r) => $this->receiptItem(
            $r, route('admin.contributions.index', ['search' => $r->receipt_no])
        ));

        return $this->searchResponse([
            ['label' => 'Farmers', 'items' => $farmers->all()],
            ['label' => 'Pending registrations', 'items' => $pending->all()],
            ['label' => 'Receipts', 'items' => $receipts->all()],
        ], ['label' => 'See all contributions matching "' . $q . '"', 'url' => route('admin.contributions.index', ['search' => $q])]);
    }
}
