<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture SaaS {{ $invoice->number }}</title>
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
        .brand { font-size: 18pt; font-weight: bold; color: #d4af37; letter-spacing: 0.05em; }
        .meta { text-align: right; font-size: 9pt; color: #6b7280; }
        .meta strong { color: #1f2937; display: block; }
        h1 { font-size: 22pt; margin: 0 0 4px 0; color: #1f2937; }
        .doc-info { display: flex; justify-content: space-between; margin-bottom: 32px; }
        .doc-info .left, .doc-info .right { flex: 1; }
        .doc-info .right { text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        th {
            text-align: left; font-size: 9pt; color: #6b7280; text-transform: uppercase;
            letter-spacing: 0.05em; padding: 8px 4px; border-bottom: 1px solid #e5e7eb;
        }
        td { padding: 8px 4px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .amount { text-align: right; font-variant-numeric: tabular-nums; }
        .totals { margin-top: 32px; text-align: right; }
        .totals .row { display: flex; justify-content: flex-end; gap: 24px; margin: 4px 0; }
        .totals .label { color: #6b7280; min-width: 160px; text-align: right; }
        .totals .value { min-width: 120px; text-align: right; font-variant-numeric: tabular-nums; }
        .totals .grand { font-weight: bold; font-size: 13pt; border-top: 2px solid #1f2937; padding-top: 8px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 9pt; font-weight: bold; text-transform: uppercase; }
        .badge-paid { background: #d1fae5; color: #047857; }
        .badge-pending { background: #fef3c7; color: #b45309; }
        .badge-overdue { background: #fee2e2; color: #b91c1c; }
        .badge-void { background: #e5e7eb; color: #4b5563; }
        footer {
            position: absolute; bottom: 12mm; left: 18mm; right: 18mm;
            border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 8pt; color: #6b7280;
            display: flex; justify-content: space-between;
        }
        .legal { margin-top: 16px; font-size: 8pt; color: #6b7280; line-height: 1.4; }
    </style>
</head>
<body>
@php
    // Les décimales sont une propriété de la devise (règle du
    // dépôt) : XAF n'en a aucune, contrairement à EUR/USD.
    $fmt = function ($amount) use ($invoice) {
        $decimals = $invoice->currency === 'XAF' ? 0 : 2;
        return number_format((float) $amount, $decimals, ',', ' ') . ' ' . $invoice->currency;
    };
@endphp
<div class="page">
    <header>
        <div>
            <div class="brand">HOTEL ERP</div>
            <div style="font-size: 9pt; color: #6b7280; margin-top: 4px;">Facturation SaaS — éditeur</div>
        </div>
        <div class="meta">
            <strong>Facture n° {{ $invoice->number }}</strong>
            Émise le {{ \Carbon\Carbon::parse($invoice->issued_at ?? $invoice->created_at ?? now())->format('d/m/Y') }}<br>
            @if($invoice->due_at)
                Échéance {{ \Carbon\Carbon::parse($invoice->due_at)->format('d/m/Y') }}<br>
            @endif
            <span class="badge badge-{{ $invoice->status }}">{{ $invoice->status }}</span>
        </div>
    </header>

    <h1>FACTURE D'ABONNEMENT</h1>

    <div class="doc-info">
        <div class="left">
            <strong style="display: block; margin-bottom: 4px;">Facturé à</strong>
            {{ $invoice->subscription?->group?->legal_name ?? $invoice->subscription?->group?->name ?? '—' }}<br>
            @if($invoice->subscription?->group?->country_code)
                {{ $invoice->subscription->group->country_code }}<br>
            @endif
            @if($invoice->subscription?->group?->tax_id)
                <small>Identifiant fiscal : {{ $invoice->subscription->group->tax_id }}</small>
            @endif
        </div>
        <div class="right">
            <strong style="display: block; margin-bottom: 4px;">Période facturée</strong>
            Du {{ optional($invoice->period_start)->format('d/m/Y') }}<br>
            au {{ optional($invoice->period_end)->format('d/m/Y') }}<br>
            Plan : {{ $invoice->subscription?->plan?->name ?? '—' }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 55%;">Description</th>
                <th style="width: 10%;" class="amount">Qté</th>
                <th style="width: 17%;" class="amount">P.U.</th>
                <th style="width: 18%;" class="amount">Montant</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->line_items ?? [] as $line)
                <tr>
                    <td>{{ $line['label'] ?? '—' }}</td>
                    <td class="amount">{{ $line['quantity'] ?? 1 }}</td>
                    <td class="amount">{{ $fmt($line['unit_price'] ?? 0) }}</td>
                    <td class="amount">{{ $fmt($line['amount'] ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="row">
            <div class="label">Sous-total</div>
            <div class="value">{{ $fmt($invoice->subtotal ?? 0) }}</div>
        </div>
        <div class="row">
            <div class="label">Taxe</div>
            <div class="value">{{ $fmt($invoice->tax ?? 0) }}</div>
        </div>
        <div class="row grand">
            <div class="label">Total</div>
            <div class="value">{{ $fmt($invoice->total ?? 0) }}</div>
        </div>
    </div>

    @if($invoice->creditNotes && $invoice->creditNotes->count())
        <div style="margin-top: 24px;">
            <strong style="font-size: 9pt;">Avoir(s) émis sur cette facture</strong>
            <table>
                <thead>
                    <tr>
                        <th>Numéro</th>
                        <th>Motif</th>
                        <th class="amount">Montant</th>
                        <th class="amount">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->creditNotes as $cn)
                        <tr>
                            <td>{{ $cn->number }}</td>
                            <td>{{ $cn->reason }}</td>
                            <td class="amount">{{ $fmt($cn->amount) }}</td>
                            <td class="amount">{{ optional($cn->issued_at)->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="legal">
        <p>Document émis par l'éditeur de la plateforme. Facture payable selon les conditions convenues avec le groupe client.</p>
        <p>Une facture émise est immuable : toute correction fait l'objet d'un avoir distinct, référencé ci-dessus le cas échéant.</p>
    </div>

    <footer>
        <div>Facturation SaaS — Hotel ERP</div>
        <div>Page générée le {{ now()->format('d/m/Y H:i') }}</div>
    </footer>
</div>
</body>
</html>
