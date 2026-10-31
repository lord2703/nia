<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Farmer;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Lookups behind the topbar search dropdown (partials/topbar-search, public/js/shared/search.js), shared by
// Admin\SearchController and Collector\SearchController. Each controller turns the rows into
// {groups: [{label, items: [...]}], all: {label, url}} with links for its own pages.
trait TopbarSearch
{
    protected int $searchLimit = 6;

    // The typed text, or null when it is too short (or not text at all) to search.
    protected function searchTerm(Request $request): ?string
    {
        $q = $request->input('q');
        $q = is_string($q) ? trim($q) : '';

        return mb_strlen($q) < 2 ? null : mb_substr($q, 0, 100);
    }

    protected function likePattern(string $q): string
    {
        return '%' . addcslashes($q, '%_\\') . '%';
    }

    protected function searchFarmers(string $q): Collection
    {
        $like = $this->likePattern($q);

        return Farmer::where(fn ($w) => $w->where('farmer_id', 'like', $like)->orWhere('name', 'like', $like))
            ->orderBy('name')
            ->limit($this->searchLimit)
            ->get(['farmer_id', 'name', 'irrigation_area', 'status']);
    }

    protected function searchReceipts(string $q): Collection
    {
        $like = $this->likePattern($q);

        return DB::table('contributions as c')
            ->leftJoin('farmers as f', 'c.farmer_id', '=', 'f.farmer_id')
            ->where(fn ($w) => $w->where('c.receipt_no', 'like', $like)->orWhere('c.invoice_no', 'like', $like))
            ->orderByDesc('c.contribution_date')
            ->limit($this->searchLimit)
            ->get(['c.receipt_no', 'c.farmer_id', 'f.name as farmer_name', 'c.contribution_date', 'c.amount', 'c.status']);
    }

    protected function searchPendingRegistrations(string $q): Collection
    {
        $like = $this->likePattern($q);

        return PendingRegistration::where('review_status', 'pending')
            ->where(fn ($w) => $w->where('farmer_id', 'like', $like)->orWhere('name', 'like', $like))
            ->orderBy('name')
            ->limit($this->searchLimit)
            ->get(['farmer_id', 'name', 'irrigation_area']);
    }

    // $actionIfInactive: keep the side button for Inactive farmers (viewing payments is fine, recording isn't).
    protected function farmerItem(object $f, string $url, ?array $action = null, bool $actionIfInactive = false): array
    {
        $inactive = $f->status !== 'Active';

        return [
            'kind'   => 'farmer',
            'title'  => $f->name,
            'sub'    => $f->farmer_id . ' · ' . ($f->irrigation_area ?: 'No area'),
            'flag'   => $inactive ? 'Inactive' : null,
            'url'    => $url,
            'action' => $inactive && ! $actionIfInactive ? null : $action,
        ];
    }

    protected function receiptItem(object $r, string $url): array
    {
        return [
            'kind'   => 'receipt',
            'title'  => $r->receipt_no,
            'amount' => (float) $r->amount,
            'sub'    => ($r->farmer_name ?: $r->farmer_id) . ' · ' . $r->contribution_date,
            'status' => $r->status,
            'url'    => $url,
        ];
    }

    // Leaves out empty groups so the dropdown can show "no matches" when nothing was found.
    protected function searchResponse(array $groups, ?array $all)
    {
        $groups = array_values(array_filter($groups, fn ($g) => count($g['items']) > 0));

        return response()->json(['groups' => $groups, 'all' => $groups ? $all : null]);
    }
}
