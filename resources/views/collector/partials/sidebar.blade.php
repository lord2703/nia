@include('partials.sidebar', ['panel' => 'Collector Panel', 'groups' => [
    'Main' => [
        ['collector.dashboard', 'collector.dashboard', 'fa-th-large', 'Dashboard'],
        ['collector.record.index', 'collector.record*', 'fa-plus-circle', 'Record Payment'],
        ['collector.contributions.index', 'collector.contributions*', 'fa-coins', 'Contributions'],
        ['collector.overdue.index', 'collector.overdue*', 'fa-exclamation-circle', 'Overdue'],
        ['collector.receipts.index', 'collector.receipts*', 'fa-receipt', 'Receipts'],
        ['collector.farmers.index', 'collector.farmers*', 'fa-users', 'Farmers'],
    ],
    'Account' => [
        ['collector.profile.index', 'collector.profile*', 'fa-user-circle', 'Profile'],
    ],
]])
