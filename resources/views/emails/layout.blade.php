{{-- Shared frame for the farmer emails sent by app/Mail/*. Child views pass $theme and $badge through @extends. --}}
@php
    $themes = [
        'green'  => ['page' => '#f0fdf4', 'border' => '#d1e8d9', 'from' => '#16a34a', 'to' => '#22c55e', 'sub' => '#dcfce7',
                     'badge_bg' => '#dcfce7', 'badge_text' => '#166534', 'box_bg' => '#f0fdf4', 'box_border' => '#bbf7d0',
                     'amount' => '#16a34a', 'amount_label' => '#166534'],
        'red'    => ['page' => '#fef2f2', 'border' => '#fecaca', 'from' => '#dc2626', 'to' => '#ef4444', 'sub' => '#fee2e2',
                     'badge_bg' => '#fee2e2', 'badge_text' => '#991b1b', 'box_bg' => '#fef2f2', 'box_border' => '#fecaca',
                     'amount' => '#dc2626', 'amount_label' => '#991b1b'],
        'orange' => ['page' => '#fff7ed', 'border' => '#fed7aa', 'from' => '#ea580c', 'to' => '#f97316', 'sub' => '#ffedd5',
                     'badge_bg' => '#ffedd5', 'badge_text' => '#9a3412', 'box_bg' => '#fff7ed', 'box_border' => '#fed7aa',
                     'amount' => '#c2410c', 'amount_label' => '#9a3412'],
    ];
    $t = $themes[$theme ?? 'green'];
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body {
        font-family: Arial, Helvetica, sans-serif;
        background: {{ $t['page'] }};
        margin: 0;
        padding: 0;
        color: #1a2e1a;
    }

    .wrap {
        max-width: 480px;
        margin: 30px auto;
        background: #ffffff;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid {{ $t['border'] }};
    }

    .head {
        background: linear-gradient(135deg, {{ $t['from'] }}, {{ $t['to'] }});
        padding: 28px 30px;
        text-align: center;
    }

    .head h1 {
        color: #ffffff;
        font-size: 18px;
        margin: 0;
    }

    .head p {
        color: {{ $t['sub'] }};
        font-size: 12px;
        margin: 4px 0 0;
    }

    .body {
        padding: 28px 30px;
    }

    .badge {
        display: inline-block;
        background: {{ $t['badge_bg'] }};
        color: {{ $t['badge_text'] }};
        font-weight: 700;
        font-size: 12px;
        padding: 5px 14px;
        border-radius: 20px;
        margin-bottom: 14px;
    }

    .row {
        padding: 10px 0;
        border-bottom: 1px solid #f0f7f2;
        font-size: 14px;
    }

    .row span {
        color: #7aaa82;
        display: block;
        font-size: 11px;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .amt {
        background: {{ $t['box_bg'] }};
        border: 1px solid {{ $t['box_border'] }};
        border-radius: 8px;
        padding: 16px;
        text-align: center;
        margin: 16px 0;
    }

    .amt .num {
        font-size: 26px;
        font-weight: 800;
        color: {{ $t['amount'] }};
    }

    .amt .lbl {
        font-size: 11px;
        color: {{ $t['amount_label'] }};
        text-transform: uppercase;
        margin-top: 4px;
    }

    .note {
        background: {{ $t['box_bg'] }};
        border: 1px solid {{ $t['box_border'] }};
        border-radius: 8px;
        padding: 12px 14px;
        margin-top: 16px;
        font-size: 13px;
    }

    .foot {
        text-align: center;
        padding: 18px;
        font-size: 11px;
        color: #a0b8a4;
        border-top: 1px solid #f0f7f2;
    }
</style>
</head>
<body>
<div class="wrap">
    <div class="head">
        <h1>BFIA Portal</h1>
        <p>Barbaza Farmers Irrigators Association</p>
    </div>
    <div class="body">
        <span class="badge">{{ $badge }}</span>
        @yield('content')
    </div>
    <div class="foot">&copy; {{ date('Y') }} Barbaza Farmers Irrigators Association. This is an automated message.</div>
</div>
</body>
</html>
