@extends('layouts.admin')
@section('title','Audit Trail')
@section('page_title','Audit Trail')

@section('content')
<link rel="stylesheet" href="@asset('css/admin/audit.css')">

<section class="audit-section">
    <div class="section-header">
        <div id="auditStatPills" class="stat-pills">
            <button type="button" class="stat-pill {{ $type === 'all' ? 'active' : '' }}" onclick="auditFilterByType('all')">
                <i class="fas fa-list" style="color: var(--brand-text);"></i>{{ number_format($totalLogs) }} Total
            </button>
            <button type="button" class="stat-pill {{ $type === 'actions' ? 'active' : '' }}" onclick="auditFilterByType('actions')">
                <i class="fas fa-cogs" style="color: #1f5f8b;"></i>{{ number_format($actionLogs) }} {{ Str::plural('Action', $actionLogs) }}
            </button>
            <button type="button" class="stat-pill {{ $type === 'logins' ? 'active' : '' }}" onclick="auditFilterByType('logins')">
                <i class="fas fa-sign-in-alt" style="color: var(--brand-text);"></i>{{ number_format($loginLogs) }} {{ Str::plural('Login', $loginLogs) }}
            </button>
            @if($failedLogins > 0)
            <button type="button" class="stat-pill {{ $type === 'failed' ? 'active' : '' }}" onclick="auditFilterByType('failed')">
                <i class="fas fa-exclamation-circle" style="color: var(--red-text);"></i>{{ number_format($failedLogins) }} Failed
            </button>
            @endif
        </div>
        <div class="toolbar-actions">
            <button class="btn-delete-selected" id="btnDeleteSelected" onclick="deleteSelected()">
                <i class="fas fa-trash"></i> Delete Selected (<span id="selectedCount">0</span>)
            </button>
            <button class="btn-delete-all" onclick="deleteAll()"><i class="fas fa-trash-alt"></i> Delete All</button>
            <a href="{{ route('admin.audit.export') }}" class="btn-export">
                <i class="fas fa-download"></i> Export
            </a>
        </div>
    </div>

    <div class="table-controls">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" aria-label="Search audit logs" placeholder="Search audit logs…" onkeyup="auditApplyFilters()">
        </div>
        @include('partials.date-menu', ['onchange' => 'auditApplyFilters'])
        @include('partials.filter-menu', ['name' => 'Module', 'icon' => 'fa-filter', 'current' => '', 'pick' => 'setModule',
            'options' => ['' => 'All', 'System' => 'System (Login)'] + collect($modules)->mapWithKeys(fn ($m) => [$m => $m])->all()])
    </div>

    <div id="auditTableWrap">
    <div class="table-card">
        <div class="table-container">
            <table class="data-table" id="auditTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="checkAll" onchange="toggleCheckAll(this)" aria-label="Select all rows"></th>
                        <th>Timestamp</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>User</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                @php
                    $action = $log->action;
                    $localTs = \App\Helpers\DateHelper::local($log->ts);
                    $actionSlug = match(true) {
                        str_contains($action, 'Login') && str_contains($action, 'Failed') => 'failedlogin',
                        $action === 'Logout'                                               => 'login',
                        str_contains($action, 'Login')                                     => 'login',
                        str_contains($action, 'Add') || str_contains($action, 'Approve')   => 'create',
                        str_contains($action, 'Edit') || str_contains($action, 'Update')   => 'update',
                        str_contains($action, 'Delete') || str_contains($action, 'Reject') => 'delete',
                        str_contains($action, 'Generate')                                  => 'export',
                        default                                                             => 'update',
                    };
                @endphp
                <tr data-id="{{ $log->log_id }}" data-timestamp="{{ $localTs->format('Y-m-d H:i:s') }}" data-module="{{ $log->module }}">
                    <td><input type="checkbox" class="row-check" value="{{ $log->log_id }}" onchange="updateDeleteSelected()" aria-label="Select this row"></td>
                    <td>
                        <span class="ts-date">{{ $localTs->format('M d, Y') }}</span>
                        <span class="ts-time"><i class="fas fa-clock"></i> {{ $localTs->format('h:i A') }}</span>
                    </td>
                    <td><span class="action-badge action-{{ $actionSlug }}">{{ $action }}</span></td>
                    <td><strong>{{ $log->module }}</strong></td>
                    <td><span class="user-pill"><i class="fas fa-user"></i> {{ $log->user }}</span></td>
                    <td>
                        <div class="desc-text">{{ $log->description }}</div>
                        @if($log->ip_address)
                        <div class="log-meta">
                            <span class="log-ip"><i class="fas fa-network-wired"></i> {{ $log->ip_address }}</span>
                        </div>
                        @endif
                    </td>
                </tr>
                @empty
                    <tr><td colspan="6" class="no-records">No audit logs found</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($total_pages > 1 || $total_logs > 0)
    <div class="pagination">
        <div class="pagination-info">
            Showing {{ $total_logs === 0 ? 0 : $offset + 1 }}–{{ min($offset + $per_page, $total_logs) }}
            of {{ number_format($total_logs) }} · Page {{ $current_page }} of {{ $total_pages }}
        </div>
        <div class="pagination-controls">
            <button onclick="auditGoPage(1)" class="page-btn {{ $current_page <= 1 ? 'disabled' : '' }}" aria-label="First page"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
            <button onclick="auditGoPage({{ $current_page - 1 }})" class="page-btn {{ $current_page <= 1 ? 'disabled' : '' }}" aria-label="Previous page"><i class="fas fa-angle-left" aria-hidden="true"></i></button>
            @for($p = max(1, $current_page - 2); $p <= min($total_pages, $current_page + 2); $p++)
                <button onclick="auditGoPage({{ $p }})" class="page-btn {{ $p === $current_page ? 'active' : '' }}">{{ $p }}</button>
            @endfor
            <button onclick="auditGoPage({{ $current_page + 1 }})" class="page-btn {{ $current_page >= $total_pages ? 'disabled' : '' }}" aria-label="Next page"><i class="fas fa-angle-right" aria-hidden="true"></i></button>
            <button onclick="auditGoPage({{ $total_pages }})" class="page-btn {{ $current_page >= $total_pages ? 'disabled' : '' }}" aria-label="Last page"><i class="fas fa-angle-double-right" aria-hidden="true"></i></button>
        </div>
    </div>
    @endif

    <div id="emptyState" style="display: none; text-align: center; padding: 60px 20px; color: var(--text-soft);">
        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
        <i class="fas fa-clipboard-list" style="font-size: 50px; color: rgba(46, 204, 113, 0.3); margin-bottom: 15px;"></i>
        <p style="font-size: 16px; font-weight: 500;">No audit logs match your filter.</p>
        </div>
    </div>
    </div>
    <div id="auditPageData"
         data-delete-url="{{ route('admin.audit.destroy') }}"
         data-export-url="{{ route('admin.audit.export') }}"
         data-csrf="{{ csrf_token() }}"
         style="display:none;"></div>
</section>

<div class="modal-overlay" id="deleteModal" onclick="if(event.target === this) closeDeleteModal()">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle" style="color: var(--red-text);"></i> Confirm Deletion</h3>
            <button class="btn-close" onclick="closeDeleteModal()" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="modal-body">
            <p id="deleteModalMsg" style="font-size: 15px; color: var(--text); margin: 0 0 6px;"></p>
            <p style="font-size: 13px; color: var(--text-soft); margin: 0;">This action <strong>cannot be undone</strong>.</p>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeDeleteModal()"><i class="fas fa-times"></i> Cancel</button>
            <button class="btn-confirm-delete" id="btnConfirmDelete" onclick="auditConfirmDelete()"><i class="fas fa-trash"></i> Delete</button>
        </div>
    </div>
</div>
@endsection