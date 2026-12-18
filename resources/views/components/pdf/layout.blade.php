@props(['kind', 'folio', 'status' => null, 'tone' => 'neutral', 'details' => []])

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $kind }} {{ $folio }}</title>
    <style>
        :root {
            --brand: #003349;
            --accent: #0098e0;
            --tint: #e9f1f7;
            --tint-soft: #f5f8fb;
            --text: #1f2933;
            --muted: #5f6b7a;
            --line: #c3cfda;
            --line-soft: #e1e8ef;
            --success: #1e7a3c;
            --warning: #a35a00;
            --danger: #b42318;
            --neutral: #3f4b5b;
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

        /* Letterhead: the logo only exists in white, so it sits on a band in the company color with a thin accent line. */
        .letterhead {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 54px;
            padding: 0 16px;
            background: var(--brand);
            border-bottom: 3px solid var(--accent);
            color: #ffffff;
        }

        .letterhead img {
            height: 34px;
        }

        .letterhead-title {
            text-align: right;
        }

        .letterhead-title h1 {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        /* Boxes of label and value, like the fields of a printed form. */
        .form-grid {
            display: grid;
            margin: 0;
            border-top: 1px solid var(--line);
            border-left: 1px solid var(--line);
        }

        .form-grid > div {
            min-height: 30px;
            padding: 4px 7px;
            border-right: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }

        .form-grid dt {
            font-size: 7.5px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .02em;
        }

        .form-grid dd {
            margin: 1px 0 0;
            font-weight: 600;
        }

        .form-grid .wide {
            grid-column: 1 / -1;
        }

        .form-grid .amount {
            background: var(--tint-soft);
        }

        .form-grid .amount dd {
            font-size: 13px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: var(--brand);
        }

        .form-grid .hint {
            font-size: 7.5px;
            color: var(--muted);
        }

        .document-details {
            margin-top: 10px;
        }

        .document-details dd {
            font-size: 10.5px;
        }

        .document-details .folio {
            background: var(--tint);
        }

        .document-details .folio dd {
            font-size: 13px;
            font-weight: 700;
            color: var(--brand);
        }

        /* The status as a stamp, in the color of how the document stands. */
        .stamp {
            display: inline-block;
            margin-top: 2px;
            padding: 1px 7px;
            border: 1.5px solid currentColor;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .section {
            margin-top: 14px;
        }

        /* Section bar of a printed form. */
        .section h2 {
            margin: 0 0 6px;
            padding: 3px 8px;
            background: var(--brand);
            border-left: 4px solid var(--accent);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: #ffffff;
        }

        /* Short sections that would read badly split: the title stays with its content. */
        .keep-together {
            page-break-inside: avoid;
        }

        .muted {
            color: var(--muted);
        }

        .strong {
            font-weight: 700;
        }

        .columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 4px 6px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: var(--tint);
            border-bottom: 1.5px solid var(--brand);
            font-size: 8px;
            font-weight: 700;
            color: var(--brand);
        }

        tbody td {
            border-bottom: 1px solid var(--line-soft);
        }

        tbody tr:nth-child(even) td {
            background: var(--tint-soft);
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

        /* Totals under a table, right-aligned as on an invoice. */
        .totals {
            width: 42%;
            margin: 6px 0 0 auto;
        }

        .totals th,
        .totals td {
            padding: 5px 8px;
            background: var(--brand);
            border: 0;
            font-size: 10px;
            color: #ffffff;
        }

        .totals td {
            font-weight: 700;
        }

        .tone-success { color: var(--success); }
        .tone-warning { color: var(--warning); }
        .tone-danger { color: var(--danger); }
        .tone-neutral { color: var(--neutral); }

        .form-grid .amount dd.tone-success { color: var(--success); }
        .form-grid .amount dd.tone-warning { color: var(--warning); }
        .form-grid .amount dd.tone-danger { color: var(--danger); }

        .note {
            margin: 6px 0 0;
            padding: 5px 7px;
            border: 1px solid var(--line);
            border-left: 3px solid var(--accent);
        }

        .note dt {
            font-size: 7.5px;
            font-weight: 600;
            color: var(--muted);
            text-transform: uppercase;
        }

        .note dd {
            margin: 1px 0 0;
        }

        /* Who sent and who authorized in the system, with the image of their signature over the line when they have one. */
        .signatures {
            display: grid;
            gap: 24px;
            margin-top: 6px;
            page-break-inside: avoid;
        }

        .signature {
            text-align: center;
        }

        .signature-space {
            border-bottom: 1px solid var(--text);
        }

        .signature-space.with-image {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            height: 64px;
        }

        .signature-space img {
            max-width: 85%;
            max-height: 62px;
        }

        .signature-name {
            min-height: 14px;
            margin-top: 4px;
            font-weight: 700;
            color: var(--brand);
        }

        .signature-detail {
            font-size: 8px;
            color: var(--muted);
        }

        .code {
            font-family: Consolas, 'Courier New', monospace;
            font-size: 7.5px;
            color: var(--muted);
        }

        /* A title never stays alone at the bottom of a page: it goes on with what it heads. */
        .section h2 {
            break-after: avoid;
            page-break-after: avoid;
        }

        /* The summary of an annex stays whole under its title; its table can go on in the next page. */
        .annex > .form-grid {
            page-break-inside: avoid;
        }

        /* Each equipment of the trip, kept whole on one page when it fits. */
        .equipment {
            margin-top: 12px;
            page-break-inside: avoid;
        }

        .equipment h3 {
            margin: 0 0 4px;
            font-size: 10px;
            font-weight: 700;
            color: var(--brand);
        }

        /* The checklist as on paper: a box per option, ticked on the one that applies. */
        table.checklist td,
        table.checklist th {
            padding-block: 2.5px;
            border: 1px solid var(--line);
            vertical-align: middle;
        }

        table.checklist th {
            border-bottom: 1.5px solid var(--brand);
        }

        table.checklist .group td {
            padding-top: 3px;
            background: var(--tint);
            font-size: 8px;
            font-weight: 700;
            color: var(--brand);
            text-transform: uppercase;
        }

        table.checklist .group .option {
            font-size: 7.5px;
            text-transform: none;
            text-align: center;
            color: var(--muted);
        }

        table.checklist .check {
            width: 11%;
            white-space: nowrap;
            text-align: center;
        }

        .box {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 11px;
            height: 11px;
            border: 1px solid #8a99a8;
            border-radius: 2px;
            background: #ffffff;
            vertical-align: middle;
        }

        .box svg {
            width: 9px;
            height: 9px;
        }

        .box.checked {
            border-color: var(--brand);
            background: var(--brand);
        }

        .box.checked.attention {
            border-color: var(--warning);
            background: var(--warning);
        }

        .photos {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 8px;
        }

        .photos figure {
            margin: 0;
            border: 1px solid var(--line);
            page-break-inside: avoid;
        }

        .photos img {
            display: block;
            width: 100%;
            height: 130px;
            object-fit: cover;
        }

        .photos figcaption {
            padding: 3px 5px;
            font-size: 8px;
            color: var(--muted);
        }

        .shots tr {
            page-break-inside: avoid;
        }

        .shots td.shot {
            width: 42%;
            padding: 3px;
        }

        .shots td.shot img {
            display: block;
            width: 100%;
            height: 170px;
            object-fit: contain;
            background: var(--tint-soft);
        }

        .photos-title {
            margin: 10px 0 0;
            font-size: 9px;
            font-weight: 600;
            color: var(--text);
        }
    </style>
</head>
<body>
    <div class="letterhead">
        @inlinedImage(public_path('images/brand/diapsa/logo-osc.png'))
        <div class="letterhead-title">
            <h1>{{ $kind }}</h1>
        </div>
    </div>

    <dl class="form-grid document-details" style="grid-template-columns: 1.2fr repeat({{ count($details) + ($status ? 1 : 0) }}, 1fr);">
        <div class="folio"><dt>Folio</dt><dd>{{ $folio }}</dd></div>
        @foreach ($details as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
        @if ($status)
            <div><dt>Estatus</dt><dd><span class="stamp tone-{{ $tone }}">{{ $status }}</span></dd></div>
        @endif
    </dl>

    {{ $slot }}
</body>
</html>
