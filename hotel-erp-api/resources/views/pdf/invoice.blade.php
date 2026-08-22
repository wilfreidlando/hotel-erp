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
        /* HOTFIX Sprint HF1 T8: legal mentions footer (Code de commerce
           art. L441-3 — French mandatory invoice mentions). */
        .legal {
            margin-top: 16px;
            font-size: 8pt;
            color: #6b7280;
            line-height: 1.4;
        }
        .legal p { margin: 2px 0; }
    </style>
</head>
<body>
<div class="page">
    <header>
        <div>
            <div class="brand">HOTEL ERP</div>
            <div style="font-size: 9pt; color: #6b7280; margin-top: 4px;">
                {{ $invoice->establishment?->legal_name ?? $invoice->establishment?->name ?? config('app.name') }}
            </div>
        </div>
        <div class="meta">
            <strong>Facture n° {{ $invoice->number }}</strong>
            Émise le {{ \Carbon\Carbon::parse($invoice->issued_at ?? $invoice->created_at ?? now())->format('d/m/Y') }}<br>
            @if($invoice->due_at)
                Échéance {{ \Carbon\Carbon::parse($invoice->due_at)->format('d/m/Y') }}<br>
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
            {{ $invoice->customer_name }}<br>
            @if($invoice->customer_address){{ $invoice->customer_address }}<br>@endif
            @if($invoice->customer_tax_id)<small>TVA intra: {{ $invoice->customer_tax_id }}</small>@endif
        </div>
        <div class="right">
            <strong style="display: block; margin-bottom: 4px;">Référence séjour</strong>
            {{ $invoice->reservation?->reference }}<br>
            Arrivée {{ optional($invoice->reservation)->check_in_date?->format('d/m/Y') }}<br>
            Départ {{ optional($invoice->reservation)->check_out_date?->format('d/m/Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 50%;">Description</th>
                <th style="width: 12%;" class="amount">Qté</th>
                <th style="width: 18%;" class="amount">P.U.</th>
                <th style="width: 20%;" class="amount">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->lines ?? [] as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    <td class="amount">{{ $line->quantity }}</td>
                    <td class="amount">{{ number_format((float) $line->unit_price, $decimals, ',', ' ') }} {{ $invoice->currency }}</td>
                    <td class="amount">{{ number_format((float) $line->amount, $decimals, ',', ' ') }} {{ $invoice->currency }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="row">
            <div class="label">Sous-total HT</div>
            <div class="value">{{ number_format((float) ($invoice->subtotal ?? 0), $decimals, ',', ' ') }} {{ $invoice->currency }}</div>
        </div>
        <div class="row">
            <div class="label">TVA</div>
            <div class="value">{{ number_format((float) ($invoice->tax_total ?? 0), $decimals, ',', ' ') }} {{ $invoice->currency }}</div>
        </div>
        @if(abs((float) ($invoice->rounding_adjustment ?? 0)) > 0)
            {{-- Chantier 3 — M30-15/D-032 : ligne d'arrondi explicite,
                 jamais absorbée silencieusement dans le total. --}}
            <div class="row">
                <div class="label">Ajustement d'arrondi</div>
                <div class="value">{{ ((float) $invoice->rounding_adjustment > 0 ? '+' : '') . number_format((float) $invoice->rounding_adjustment, $decimals, ',', ' ') }} {{ $invoice->currency }}</div>
            </div>
        @endif
        <div class="row grand">
            <div class="label">Total TTC</div>
            <div class="value">{{ number_format((float) ($invoice->total ?? 0), $decimals, ',', ' ') }} {{ $invoice->currency }}</div>
        </div>
        @if(($invoice->paid_amount ?? 0) > 0)
            <div class="row">
                <div class="label">Réglé</div>
                <div class="value">{{ number_format((float) $invoice->paid_amount, $decimals, ',', ' ') }} {{ $invoice->currency }}</div>
            </div>
            <div class="row grand">
                <div class="label">Solde dû</div>
                <div class="value">{{ number_format((float) $invoice->balance, $decimals, ',', ' ') }} {{ $invoice->currency }}</div>
            </div>
        @endif
    </div>

    @if($invoice->taxes && $invoice->taxes->count())
    <div style="margin-top: 16px;">
        <strong style="font-size: 9pt;">Détail des taxes</strong>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Libellé</th>
                    <th class="amount">Taux</th>
                    <th class="amount">Base</th>
                    <th class="amount">Montant</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->taxes as $tax)
                    <tr>
                        <td>{{ $tax->tax_code }}</td>
                        <td>{{ $tax->tax_label }}</td>
                        <td class="amount">{{ number_format((float) $tax->rate * 100, 2, ',', ' ') }}%</td>
                        <td class="amount">{{ number_format((float) $tax->base, $decimals, ',', ' ') }} {{ $invoice->currency }}</td>
                        <td class="amount">{{ number_format((float) $tax->amount, $decimals, ',', ' ') }} {{ $invoice->currency }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="legal">
        @if($invoice->establishment)
            <p><strong>{{ $invoice->establishment->legal_name ?? $invoice->establishment->name }}</strong>
                @if($invoice->establishment->tax_id) — N° TVA: {{ $invoice->establishment->tax_id }}@endif
            </p>
        @endif
        <p>Conditions de paiement: payable à réception. En cas de retard, pénalités de 3 fois le taux d'intérêt légal et indemnité forfaitaire de recouvrement de 40€ (art. L441-3 et D441-5 du Code de commerce).</p>
        <p>Pas d'escompte pour règlement anticipé. Aucun acompte ne constitue un droit acquis à une remise.</p>
    </div>

    <footer>
        <div>
            {{ $invoice->establishment?->name ?? config('app.name') }}
        </div>
        <div>Page générée le {{ now()->format('d/m/Y H:i') }}</div>
    </footer>
</div>
</body>
</html>