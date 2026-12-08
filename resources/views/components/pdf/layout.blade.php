@props(['kind', 'folio', 'icon' => 'file-text', 'subtitle' => null, 'date' => null, 'status' => null, 'tone' => 'neutral'])

@php
    $statusIcon = match ($tone) {
        'success' => 'circle-check',
        'warning' => 'clock',
        'danger' => 'circle-x',
        default => 'circle-dashed',
    };
@endphp

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $kind }} {{ $folio }}</title>
    <style>
        :root {
            --brand: #003349;
            --brand-deep: #00243a;
            --accent: #0098e0;
            --accent-soft: #e8f5fd;
            --text: #1f2937;
            --muted: #64748b;
            --line: #dce5ee;
            --success: #15803d;
            --success-soft: #eaf8ef;
            --warning: #b45309;
            --warning-soft: #fef6e8;
            --danger: #c62828;
            --danger-soft: #fdeeee;
            --indigo: #5b4fc4;
            --indigo-soft: #f2f0fd;
            --neutral: #475569;
            --neutral-soft: #f1f5f9;
            --teal: #0d8a8a;
            --teal-soft: #e4f6f5;
            --orange: #e0601b;
            --orange-soft: #fff0e5;
            --amber: #c98a06;
            --amber-soft: #fff6dc;
            --rose: #d03a6b;
            --rose-soft: #fdebf1;
            --violet: #8b3fc9;
            --violet-soft: #f5ecfc;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 9.5px;
            line-height: 1.4;
            color: var(--text);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        p {
            margin: 0;
        }

        .icon {
            width: 13px;
            height: 13px;
            flex-shrink: 0;
        }

        /* Letterhead: brand band with the logo, folio on a slanted accent block. */
        .letterhead {
            display: flex;
            justify-content: space-between;
            height: 66px;
            background: linear-gradient(100deg, var(--brand-deep) 0%, var(--brand) 55%, #004a6b 100%);
            border-radius: 8px;
            overflow: hidden;
        }

        .letterhead-logo {
            display: flex;
            align-items: center;
            padding-left: 18px;
        }

        .letterhead-logo img {
            height: 42px;
        }

        .letterhead-folio {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-end;
            min-width: 240px;
            padding: 0 20px 0 52px;
            color: #ffffff;
            background: linear-gradient(110deg, #0086c9 0%, var(--accent) 60%, #2bb0ee 100%);
            clip-path: polygon(30px 0, 100% 0, 100% 100%, 0 100%);
        }

        .letterhead-folio small {
            font-size: 8px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            opacity: .85;
        }

        .letterhead-folio strong {
            font-size: 17px;
            letter-spacing: .02em;
        }

        .letterhead-folio span {
            font-size: 8.5px;
            opacity: .9;
        }

        .title-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 12px 0 10px;
        }

        .title-main {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .title-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--accent-soft);
            border: 1px solid #cbe8f9;
            color: var(--accent);
        }

        .title-icon .icon {
            width: 21px;
            height: 21px;
        }

        .title-row h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: var(--brand);
        }

        .title-row .subtitle {
            font-size: 10px;
            color: var(--muted);
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px 5px 10px;
            border: 1px solid currentColor;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .status .icon {
            width: 15px;
            height: 15px;
        }

        .tone-success { color: var(--success); background: var(--success-soft); }
        .tone-warning { color: var(--warning); background: var(--warning-soft); }
        .tone-danger { color: var(--danger); background: var(--danger-soft); }
        .tone-neutral { color: var(--neutral); background: var(--neutral-soft); }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }

        /* KPI card: solid icon tile and a top stripe in the card's own color. */
        .stat {
            display: flex;
            gap: 9px;
            padding: 10px;
            border: 1px solid var(--line);
            border-top: 3px solid var(--tone);
            border-radius: 8px;
            background: linear-gradient(160deg, #ffffff 0%, var(--tone-soft) 100%);
        }

        .stat-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 26px;
            height: 26px;
            flex-shrink: 0;
            border-radius: 7px;
            background: var(--tone);
            color: #ffffff;
        }

        .stat-icon .icon {
            width: 15px;
            height: 15px;
        }

        .stat-label {
            font-size: 7.5px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--tone);
        }

        .stat-amount {
            margin-top: 2px;
            font-size: 15px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: var(--brand);
        }

        .stat-hint {
            font-size: 8px;
            color: var(--muted);
        }

        /* Sections as soft cards with a tinted header strip. */
        .card {
            margin-top: 9px;
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
            page-break-inside: avoid;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            background: linear-gradient(90deg, var(--tone-soft) 0%, #ffffff 100%);
            border-bottom: 1px solid var(--line);
            border-left: 3px solid var(--tone);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--brand);
        }

        .card-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 20px;
            height: 20px;
            border-radius: 6px;
            background: var(--tone);
            color: #ffffff;
        }

        .card-icon .icon {
            width: 12px;
            height: 12px;
        }

        .card-body {
            padding: 10px 12px;
        }

        .muted {
            color: var(--muted);
        }

        .columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .fields {
            margin: 0;
        }

        .fields div {
            display: grid;
            grid-template-columns: 16px 36% 1fr;
            align-items: center;
            padding: 4px 0;
            border-bottom: 1px solid #eef2f6;
        }

        .fields div:last-child {
            border-bottom: 0;
        }

        .fields .icon {
            width: 11px;
            height: 11px;
            color: var(--accent);
        }

        .fields dt {
            color: var(--muted);
        }

        .fields dd {
            margin: 0;
            font-weight: 600;
            color: var(--brand);
        }

        .callout {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 9px;
            padding: 8px 12px;
            background: linear-gradient(90deg, var(--accent-soft) 0%, #f5fbff 100%);
            border: 1px solid #cbe8f9;
            border-radius: 8px;
            font-size: 10px;
            color: var(--brand);
        }

        .callout .icon {
            width: 15px;
            height: 15px;
            color: var(--accent);
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        th,
        td {
            padding: 6px 8px;
            text-align: left;
            vertical-align: middle;
        }

        th {
            background: var(--brand);
            color: #ffffff;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            box-shadow: 1px 0 0 0 var(--brand);
        }

        th:first-child {
            border-top-left-radius: 6px;
        }

        th:last-child {
            border-top-right-radius: 6px;
        }

        tbody td {
            border-bottom: 1px solid #eef2f6;
        }

        /* The vehicle checklist: its 25 rows and the trip data fit on one page. */
        table.compact tbody td {
            padding-block: 4px;
        }

        tbody tr:nth-child(even) td {
            background: #f6fafd;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .strong {
            font-weight: 700;
            color: var(--brand);
        }

        .type {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .type-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 24px;
            height: 24px;
            flex-shrink: 0;
            border-radius: 6px;
            background: var(--tone-soft);
            color: var(--tone);
        }

        .type-icon .icon {
            width: 13px;
            height: 13px;
        }

        .total-pill {
            display: flex;
            justify-content: flex-end;
            margin-top: 10px;
        }

        .total-pill span,
        .total-pill strong {
            padding: 7px 16px;
            font-variant-numeric: tabular-nums;
        }

        .total-pill span {
            background: var(--accent-soft);
            border-radius: 6px 0 0 6px;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--brand);
        }

        .total-pill strong {
            background: var(--brand);
            border-radius: 0 6px 6px 0;
            font-size: 14px;
            color: #ffffff;
        }

        .chip {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 8px;
            font-weight: 700;
        }

        .signature {
            padding: 8px 10px 10px;
            border: 1px solid var(--line);
            border-top: 3px solid var(--tone);
            border-radius: 8px;
            text-align: center;
            background: linear-gradient(180deg, var(--tone-soft) 0%, #ffffff 45%);
        }

        .signature-date {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 4px;
            height: 16px;
            font-size: 8px;
            color: var(--muted);
        }

        .signature-name {
            min-height: 22px;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px dashed var(--tone);
            font-size: 10.5px;
            font-weight: 700;
            color: var(--brand);
        }

        .code {
            font-family: Consolas, 'Courier New', monospace;
            font-size: 7.5px;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <div class="letterhead">
        <div class="letterhead-logo">
            @inlinedImage(public_path('images/brand/diapsa/logo-osc.png'))
        </div>
        <div class="letterhead-folio">
            <small>Folio</small>
            <strong>{{ $folio }}</strong>
            @if ($date)
                <span>{{ $date }}</span>
            @endif
        </div>
    </div>

    <div class="title-row">
        <div class="title-main">
            <div class="title-icon"><x-dynamic-component :component="'lucide-'.$icon" class="icon" /></div>
            <div>
                <h1>{{ $kind }}</h1>
                @if ($subtitle)
                    <div class="subtitle">{{ $subtitle }}</div>
                @endif
            </div>
        </div>
        @if ($status)
            <div class="status tone-{{ $tone }}">
                <x-dynamic-component :component="'lucide-'.$statusIcon" class="icon" />
                {{ $status }}
            </div>
        @endif
    </div>

    {{ $slot }}
</body>
</html>
