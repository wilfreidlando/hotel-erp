<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture {{ $invoice->number }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11pt;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }
        .page {
            width: 210mm;
            min-height: 297mm;
            padding: 18mm 18mm 22mm 18mm;
            margin: 0 auto;
            background: white;
            position: relative;
        }
        header {
            border-bottom: 2px solid #d4af37;
            padding-bottom: 12px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .brand {
            font-size: 18pt;
            font-weight: bold;
            color: #d4af37;
            letter-spacing: 0.05em;
        }
        .meta {
            text-align: right;
            font-size: 9pt;
            color: #6b7280;
        }
        .meta strong {
            color: #1f2937;
            display: block;
        }
        h1 {
            font-size: 22pt;
            margin: 0 0 4px 0;
            color: #1f2937;
        }
        .doc-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 32px;
        }
        .doc-info .left, .doc-info .right {
            flex: 1;
        }
        .doc-info .right { text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        th {
            text-align: left;
            font-size: 9pt;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 8px 4px;
            border-bottom: 1px solid #e5e7eb;
        }
        td {
            padding: 8px 4px;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: top;
        }
        .amount { text-align: right; font-variant-numeric: tabular-nums; }
        .totals {
            margin-top: 32px;
            text-align: right;
        }
        .totals .row { display: flex; justify-content: flex-end; gap: 24px; margin: 4px 0; }
        .totals .label { color: #6b7280; min-width: 160px; text-align: right; }
        .totals .value { min-width: 120px; text-align: right; font-variant-numeric: tabular-nums; }
        .totals .grand { font-weight: bold; font-size: 13pt; border-top: 2px solid #1f2937; padding-top: 8px; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-paid { background: #d1fae5; color: #047857; }
        .badge-partial { background: #fef3c7; color: #b45309; }
        .badge-due { background: #fee2e2; color: #b91c1c; }
        footer {
            position: absolute;
            bottom: 12mm;
            left: 18mm;
            right: 18mm;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            font-size: 8pt;
            color: #6b7280;
            display: flex;
            justify-content: space-between;
        }
    </style>
</head>
<body>
<div class="page">
    <header>
        <div>
            <div class="brand">HOTEL ERP</div>
            <div style="font-size: 9pt; color: #6b7280; margin-top: 4px;">
                {{ $invoice->establishment?->name ?? config('app.name') }}
            </div>
        </div>
        <div class="meta">
            <strong>Facture n° {{ $invoice->number }}</strong>
            Émise le {{ \Carbon\Carbon::parse($invoice->issued_at ?? now())->format('d/m/Y') }}<br>
            @if($invoice->due_date)
                Échéance {{ \Carbon\Carbon::parse($invoice->due_date)->format('d/m/Y') }}<br>
            @endif
            @if($invoice->status)
                <span class="badge badge-{{ $invoice->status }}">{{ $invoice->status }}</span>
            @endif
        </div>
    </header>

    <h1>FACTURE</h1>

    <div class="doc-info">
        <div class="left">
            <strong style="display: block; margin-bottom: 4px;">Facturé à</strong>
            {{ $invoice->guest?->first_name }} {{ $invoice->guest?->last_name }}<br>
            @if($invoice->guest?->email){{ $invoice->guest->email }}<br>@endif
            @if($invoice->guest?->phone){{ $invoice->guest->phone }}@endif
        </div>
        <div class="right">
            <strong style="display: block; margin-bottom: 4px;">Référence séjour</strong>
            {{ $invoice->reservation?->reference }}<br>
            Arrivée {{ \Carbon\Carbon::parse($invoice->reservation?->check_in_date)->format('d/m/Y') }}<br>
            Départ {{ \Carbon\Carbon::parse($invoice->reservation?->check_out_date)->format('d/m/Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 50%;">Description</th>
                <th style="width: 12%;" class="amount">Qté</th>
                <th style="width: 18%;" class="amount">P.U. HT</th>
                <th style="width: 20%;" class="amount">Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->lines ?? [] as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    <td class="amount">{{ $line->quantity }}</td>
                    <td class="amount">{{ number_format((float) $line->unit_price_ht, 2, ',', ' ') }} €</td>
                    <td class="amount">{{ number_format((float) $line->total_ht, 2, ',', ' ') }} €</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="row">
            <div class="label">Sous-total HT</div>
            <div class="value">{{ number_format((float) ($invoice->subtotal_ht ?? $invoice->subtotal), 2, ',', ' ') }} €</div>
        </div>
        <div class="row">
            <div class="label">TVA</div>
            <div class="value">{{ number_format((float) ($invoice->tax_total ?? 0), 2, ',', ' ') }} €</div>
        </div>
        <div class="row grand">
            <div class="label">Total TTC</div>
            <div class="value">{{ number_format((float) ($invoice->total ?? $invoice->total_amount), 2, ',', ' ') }} €</div>
        </div>
    </div>

    <footer>
        <div>
            {{ $invoice->establishment?->name ?? config('app.name') }}
            @if($invoice->establishment?->tax_id) — TVA {{ $invoice->establishment->tax_id }}@endif
        </div>
        <div>Page générée le {{ now()->format('d/m/Y H:i') }}</div>
    </footer>
</div>
</body>
</html>