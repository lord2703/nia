@include('partials.sidebar', ['panel' => 'Admin Panel', 'groups' => [
    'Main' => [
        ['admin.dashboard', 'admin.dashboard', 'fa-th-large', 'Dashboard'],
        ['admin.farmers.index', 'admin.farmers*', 'fa-users', 'Farmers', $pending_reg_count ?? 0],
        ['admin.contributions.index', 'admin.contributions*', 'fa-coins', 'Contributions'],
        ['admin.reports.index', 'admin.reports*', 'fa-file-alt', 'Reports'],
    ],
    'System' => [
        ['admin.audit.index', 'admin.audit*', 'fa-clipboard-list', 'Audit Trail'],
        ['admin.users.index', 'admin.users*', 'fa-user-cog', 'Users'],
        ['admin.settings.index', 'admin.settings*', 'fa-cog', 'Settings'],
    ],
    'Account' => [
        ['admin.profile.index', 'admin.profile*', 'fa-user-circle', 'Profile'],
    ],
]])
