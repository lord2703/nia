<?php

namespace App\Http\Controllers\Collector\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Query-string filters shared by the collector Contributions page, its CSV export and the Receipts page:
// ?status, ?season, ?method, ?from, ?to, ?search.
trait FiltersContributions
{
    protected function filteredQuery(Request $request): array
    {
        $filters = [
            'filter_status' => (string) $request->input('status', ''),
            'filter_season' => (string) $request->input('season', ''),
            'filter_method' => (string) $request->input('method', ''),
            'filter_from'   => (string) $request->input('from', ''),
            'filter_to'     => (string) $request->input('to', ''),
            'search'        => trim((string) $request->input('search', '')),
        ];

        $query = DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id');

        if ($filters['filter_status']) $query->where('c.status', $filters['filter_status']);
        if ($filters['filter_season']) $query->where('c.cropping_season', $filters['filter_season']);
        if ($filters['filter_method']) $query->where('c.payment_method', $filters['filter_method']);
        if ($filters['filter_from'])   $query->where('c.contribution_date', '>=', $filters['filter_from']);
        if ($filters['filter_to'])     $query->where('c.contribution_date', '<=', $filters['filter_to']);
        if ($filters['search']) {
            $like = '%' . addcslashes($filters['search'], '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('c.receipt_no', 'like', $like)
                  ->orWhere('f.name', 'like', $like)
                  ->orWhere('c.farmer_id', 'like', $like);
            });
        }

        return [$query, $filters];
    }
}
