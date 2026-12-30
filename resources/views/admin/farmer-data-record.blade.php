{{-- Printable personal data record. --}}
@php
    use App\Helpers\DateHelper;
    $labels = [
        'farmer_id' => 'Farmer ID', 'name' => 'Full name', 'irrigation_area' => 'Irrigation area', 'contact' => 'Contact number',
        'email' => 'Email', 'date_of_birth' => 'Date of birth', 'birthplace' => 'Place of birth', 'address' => 'Address',
        'civil_status' => 'Civil status', 'spouse_name' => 'Spouse', 'spouse_age' => "Spouse's age", 'num_children' => 'Number of children',
        'occupation' => 'Occupation', 'other_livelihood' => 'Palangitan-an magluwas sa pagpanguma', 'education' => 'Education', 'farm_size' => 'Farm size (ha)', 'crop_type' => 'Crop type',
        'tenurial_status' => 'Tenurial status', 'position_in_ia' => 'Position in IA', 'owner_name' => 'Land owner',
        'owner_address' => "Land owner's address", 'membership_fee_paid' => 'Membership fee paid', 'receipt_no' => 'Membership receipt no.',
        'association_name' => "Irrigators' Association", 'applicant_signature' => 'Signed by (applicant)', 'recommended_by' => 'Recommended by',
        'board_meeting_date' => 'Board meeting date', 'date_of_payment' => 'Membership fee date', 'membership_status' => 'Membership status', 'status' => 'Account status',
        'total_paid' => 'Total paid', 'notes' => 'Notes',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Data Record — {{ $farmer->farmer_id }}</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #1e293b;
            margin: 0;
            padding: 24px;
        }

        .top-bar {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 14px;
        }

        .top-bar button {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            background: #15803d;
            color: #ffffff;
        }

        .head {
            text-align: center;
            margin-bottom: 18px;
        }

        .head img {
            width: 56px;
            height: 56px;
            object-fit: contain;
        }

        .head h1 {
            font-size: 18px;
            color: #0a4d8c;
            margin: 6px 0 2px;
        }

        .head p {
            margin: 0;
            color: #475569;
        }

        h2 {
            font-size: 14px;
            color: #15803d;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 4px;
            margin: 20px 0 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .fields th {
            width: 32%;
            color: #475569;
            font-weight: 600;
        }

        .list th {
            background: #f1f5f9;
        }

        .note {
            margin-top: 22px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            color: #475569;
        }

        @media print {
            .top-bar {
                display: none;
            }

            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <div class="head">
        <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA logo">
        <h1>Personal Data Record</h1>
        <p>Barbaza Farmers Irrigators Association</p>
        <p>Prepared {{ DateHelper::now()->format('F d, Y g:i A') }}{{ $preparedBy ? ' by ' . $preparedBy : '' }}</p>
    </div>

    <h2>Profile</h2>
    <table class="fields">
        @foreach($labels as $column => $label)
            <tr><th scope="row">{{ $label }}</th><td>{{ $farmer->{$column} ?? '—' }}</td></tr>
        @endforeach
        <tr><th scope="row">Sahi sang Pagpanguma</th><td>{{ collect([$farmer->sahi_aktwal ? 'Aktwal nga nagapanguma' : null, $farmer->sahi_ginasuhulan ? 'May ginasuhulan' : null])->filter()->implode(', ') ?: '—' }}</td></tr>
        @foreach($farmer->land_parcels ?? [] as $parcel)
            <tr><th scope="row">Land {{ $loop->iteration }}</th><td>{{ collect(['IA' => $parcel['ia_name'] ?? null, 'TSAG/Sector' => $parcel['sector_no'] ?? null, 'Turn-out' => $parcel['turnout_no'] ?? null, 'Lot' => $parcel['lot_no'] ?? null, 'Size' => $parcel['area'] ?? null, 'Irrigated' => $parcel['irrigated'] ?? null, 'Not irrigated' => $parcel['not_irrigated'] ?? null, 'Reason' => $parcel['reason'] ?? null])->filter()->map(fn ($value, $label) => "$label: $value")->implode('; ') }}</td></tr>
        @endforeach
        <tr><th scope="row">Registered</th><td>{{ DateHelper::local($farmer->created_at)?->format('F d, Y') ?? '—' }}</td></tr>
        <tr><th scope="row">Privacy consent</th><td>{{ $farmer->privacy_consent_at ? 'Given online on ' . DateHelper::local($farmer->privacy_consent_at)->format('F d, Y g:i A') : 'On the signed paper membership form' }}</td></tr>
    </table>

    <h2>Contributions ({{ $contributions->count() }})</h2>
    @if($contributions->isEmpty())
        <p>No contributions recorded.</p>
    @else
        <table class="list">
            <thead><tr><th scope="col">Date</th><th scope="col">Receipt</th><th scope="col">Invoice</th><th scope="col">Season</th><th scope="col">Method</th><th scope="col">Status</th><th scope="col">Amount</th></tr></thead>
            <tbody>
                @foreach($contributions as $c)
                    <tr>
                        <td>{{ $c->contribution_date }}</td>
                        <td>{{ $c->receipt_no }}</td>
                        <td>{{ $c->invoice_no ?? '—' }}</td>
                        <td>{{ $c->cropping_season ?? '—' }}</td>
                        <td>{{ $c->payment_method ?? '—' }}</td>
                        <td>{{ $c->status }}</td>
                        <td>&#8369;{{ number_format($c->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Registration applications ({{ $registrations->count() }})</h2>
    @if($registrations->isEmpty())
        <p>Registered directly by BFIA staff.</p>
    @else
        <table class="list">
            <thead><tr><th scope="col">Submitted</th><th scope="col">Through</th><th scope="col">Decision</th><th scope="col">Decided</th><th scope="col">Note</th></tr></thead>
            <tbody>
                @foreach($registrations as $r)
                    <tr>
                        <td>{{ DateHelper::local($r->submitted_at)?->format('M d, Y') ?? '—' }}</td>
                        <td>{{ $r->submitted_by ? 'Collector' : 'Public website' }}</td>
                        <td>{{ ucfirst($r->review_status) }}</td>
                        <td>{{ DateHelper::local($r->reviewed_at)?->format('M d, Y') ?? '—' }}</td>
                        <td>{{ $r->review_note ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="note">
        This is all the personal information the BFIA Portal holds about this member. It is given in response to a request under the
        Data Privacy Act of 2012 (RA 10173). To correct any detail, contact the BFIA office.
    </div>
</body>
</html>
