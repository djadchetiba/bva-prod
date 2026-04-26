@php
    $mainClient = $order->order_members->where('is_main', true)->first() ?? $order->order_members->first();
    $additionalMembers = $order->order_members->reject(fn($m) => $mainClient && $m->id === $mainClient->id)->values();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu BVA — Commande #{{ $order->id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background: #fff;
            color: #111;
            font-size: 12px;
        }

        /* ── PAGE ── */
        .page {
            width: 100%;
            min-height: 285mm;
            margin: 0 auto;
            padding: 0;
            position: relative;
            background: #fff;
            overflow: hidden;
        }



        .content {
            position: relative;
            z-index: 1;
        }

        /* ── HEADER ── */
        .header-amber-bar {
            height: 5px;
            background: #F5A623;
            width: 100%;
        }

        .header {
            padding: 18px 28px 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .agency-name {
            font-size: 18px;
            font-weight: 800;
            color: #1B3A8C;
            letter-spacing: -0.3px;
        }

        .agency-sub {
            font-size: 8px;
            color: #888;
            margin-top: 2px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .recu-label {
            font-size: 26px;
            font-weight: 900;
            color: #1B3A8C;
            letter-spacing: -1px;
            line-height: 1;
        }

        .header-divider {
            height: 1px;
            background: #1B3A8C;
            margin: 0 28px;
        }

        /* ── META ROW ── */
        .meta-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 28px;
            border-bottom: 1px solid #eee;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .meta-label {
            font-size: 8px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .meta-value {
            font-size: 9px;
            font-weight: 700;
            color: #111;
        }

        /* ── SECTION ── */
        .section {
            margin: 14px 28px 0;
        }

        .section-header {
            background: #1B3A8C;
            color: #fff;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 5px 10px;
            margin-bottom: 14px;
        }

        /* ── FIELD GRID ── */
        .field-grid {
            display: grid;
            gap: 14px 20px;
            padding: 0 4px;
        }

        .grid-2 { grid-template-columns: 1fr 1fr; }
        .grid-3 { grid-template-columns: 1fr 1fr 1fr; }
        .grid-1 { grid-template-columns: 1fr; }

        .field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .field-label {
            font-size: 7.5px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .field-line {
            border: none;
            border-bottom: 1px dashed #bbb;
            height: 16px;
            width: 100%;
            background: transparent;
        }

        /* ── MEMBERS TABLE ── */
        .members-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 4px;
        }

        .members-table thead tr {
            background: #f4f4f4;
        }

        .members-table th {
            font-size: 7.5px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            padding: 5px 8px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .members-table td {
            padding: 7px 8px;
            border-bottom: 1px dashed #e0e0e0;
            font-size: 9px;
            color: #111;
        }

        .members-table .row-num {
            font-size: 7.5px;
            color: #aaa;
            font-weight: 600;
            width: 24px;
        }

        .members-table .principal-badge {
            display: inline-block;
            background: #F5A623;
            color: #111;
            font-size: 6.5px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 3px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-left: 4px;
        }

        /* ── PAYMENT STATUS CHECKBOXES ── */
        .status-row {
            display: flex;
            gap: 20px;
            align-items: center;
            padding: 2px 4px;
        }

        .status-option {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 9px;
            color: #333;
        }

        .checkbox {
            width: 10px;
            height: 10px;
            border: 1px solid #1B3A8C;
            display: inline-block;
            flex-shrink: 0;
            border-radius: 2px;
        }

        /* Filled checkbox for dynamic use */
        .checkbox.checked {
            background: #1B3A8C;
            position: relative;
        }
        .checkbox.checked::after {
            content: '';
            position: absolute;
            left: 2px;
            top: 0px;
            width: 4px;
            height: 7px;
            border: 1.5px solid #fff;
            border-left: none;
            border-top: none;
            transform: rotate(45deg);
        }

        /* ── AMOUNT HIGHLIGHT ── */
        .amount-box {
            background: #f9f6ee;
            border-left: 3px solid #F5A623;
            padding: 8px 12px;
            margin: 0 4px;
        }

        .amount-box .amount-label {
            font-size: 7.5px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .amount-box .amount-value {
            font-size: 14px;
            font-weight: 800;
            color: #1B3A8C;
            margin-top: 2px;
        }

        .amount-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        /* ── NOTES ── */
        .notes-lines {
            padding: 0 4px;
        }

        .note-line {
            border-bottom: 1px dashed #ccc;
            height: 20px;
            margin-bottom: 8px;
        }

        /* ── SIGNATURE ROW ── */
        .signature-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 14px 28px 0;
            padding-top: 6px;
        }

        .sig-block {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .sig-label {
            font-size: 7.5px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sig-line {
            border-bottom: 1px solid #bbb;
            height: 28px;
        }

        /* ── FOOTER ── */
        .footer-container {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
        }
        .footer-amber-bar {
            height: 2px;
            background: #F5A623;
        }

        .footer {
            background: #1B3A8C;
            padding: 10px 28px;
            text-align: center;
        }

        .footer-agency {
            font-size: 8.5px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 3px;
        }

        .footer-info {
            font-size: 7px;
            color: #A8B8E8;
            line-height: 1.6;
        }

        /* ── PRINT ── */
        @media print {
            body { margin: 0; }
            .page { margin: 0; width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>



<div class="page">
    <div class="content">

        {{-- ── HEADER ── --}}
        <div class="header-amber-bar"></div>

        <div class="header">
            <div>
                <div class="agency-name">Bureau Visa Alger</div>
                <div class="agency-sub">Agence de voyages &amp; visas</div>
            </div>
            <div class="recu-label">REÇU</div>
        </div>

        <div class="header-divider"></div>

        {{-- ── META ROW ── --}}
        <div class="meta-row">
            <div class="meta-item">
                <span class="meta-label">Date :</span>
                <span class="meta-value">{{ $order->created_at->format('d / m / Y') }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Agent :</span>
                <span class="meta-value">{{ optional($order->agent)->name }}</span>
            </div>
        </div>

        @if($mainClient)
        {{-- ── CLIENT PRINCIPAL ── --}}
        <div class="section" style="margin-top: 16px;">
            <div class="section-header">Client Principal</div>

            <div class="field-grid grid-2" style="margin-bottom: 14px;">
                <div class="field">
                    <span class="field-label">Nom</span>
                    <div class="field-line" style="border-bottom: 1px dashed #bbb; padding-bottom: 3px; font-size:11px; font-weight:700; color:#111;">
                        {{ $mainClient->last_name }}
                    </div>
                </div>
                <div class="field">
                    <span class="field-label">Prénom</span>
                    <div class="field-line" style="border-bottom: 1px dashed #bbb; padding-bottom: 3px; font-size:11px; font-weight:700; color:#111;">
                        {{ $mainClient->first_name }}
                    </div>
                </div>
            </div>

            <div class="field-grid grid-1" style="margin-bottom: 14px;">
                <div class="field">
                    <span class="field-label">Téléphone</span>
                    <div class="field-line" style="border-bottom: 1px dashed #bbb; padding-bottom: 3px; font-size:11px; color:#111;">
                        {{ $mainClient->phone }}
                    </div>
                </div>
            </div>

            <div class="field-grid grid-3">
                <div class="field">
                    <span class="field-label">N° Passeport</span>
                    <div class="field-line" style="border-bottom: 1px dashed #bbb; padding-bottom: 3px; font-size:10px; color:#111;">
                        {{ $mainClient->passport_number ?? '—' }}
                    </div>
                </div>
                <div class="field">
                    <span class="field-label">Date d'expiration</span>
                    <div class="field-line" style="border-bottom: 1px dashed #bbb; padding-bottom: 3px; font-size:10px; color:#111;">
                        {{ $mainClient->passport_expiry ? \Carbon\Carbon::parse($mainClient->passport_expiry)->format('m / Y') : '—' }}
                    </div>
                </div>
                <div class="field">
                    <span class="field-label">Wilaya / Lieu</span>
                    <div class="field-line" style="border-bottom: 1px dashed #bbb; padding-bottom: 3px; font-size:10px; color:#111;">
                        {{ $mainClient->passport_wilaya ?? '—' }}
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- ── MEMBRES SUPPLÉMENTAIRES (only if more than 1 client) ── --}}
        @if($additionalMembers->count() > 0)
        <div class="section" style="margin-top: 16px;">
            <div class="section-header">Membres Supplémentaires</div>

            <table class="members-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Additional members --}}
                    @foreach($additionalMembers as $i => $member)
                    <tr>
                        <td class="row-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $member->last_name }}</td>
                        <td>{{ $member->first_name }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        {{-- ── SERVICE & PAIEMENT ── --}}
        <div class="section" style="margin-top: 16px;">
            <div class="section-header">Service &amp; Paiement</div>

            <div class="field-grid grid-1" style="margin-bottom: 14px;">
                <div class="field">
                    <span class="field-label">Service</span>
                    <div style="border-bottom: 1px dashed #bbb; padding-bottom: 3px; font-size:11px; font-weight:700; color:#111;">
                        {{ optional($order->service)->name }}
                    </div>
                </div>
            </div>

            {{-- Payment status checkboxes --}}
            <div style="margin-bottom: 14px; padding: 0 4px;">
                <div class="field-label" style="margin-bottom: 8px;">Statut du paiement</div>
                <div class="status-row">
                    <div class="status-option">
                        <div class="checkbox {{ $order->payment_status === 'paid' ? 'checked' : '' }}"></div>
                        <span>Complet</span>
                    </div>
                    <div class="status-option">
                        <div class="checkbox {{ $order->payment_status === 'deposit' ? 'checked' : '' }}"></div>
                        <span>Acompte</span>
                    </div>
                    <div class="status-option">
                        <div class="checkbox {{ in_array($order->payment_status, ['no_payment', 'pending']) ? 'checked' : '' }}"></div>
                        <span>En attente</span>
                    </div>
                    <div class="status-option">
                        <div class="checkbox {{ $order->payment_status === 'canceled' ? 'checked' : '' }}"></div>
                        <span>Annulé</span>
                    </div>
                </div>
            </div>

            {{-- Amounts — only shown if deposit --}}
            @if($order->payment_status === 'deposit')
            <div class="amount-grid">
                <div class="amount-box">
                    <div class="amount-label">Montant versé</div>
                    <div class="amount-value">{{ number_format($order->deposit_amount, 0, ',', ' ') }} DZD</div>
                </div>
                <div class="amount-box" style="border-left-color: #842029;">
                    <div class="amount-label">Reste à payer</div>
                    <div class="amount-value" style="color: #842029;">
                        {{ number_format(($order->total_amount ?? 0) - ($order->deposit_amount ?? 0), 0, ',', ' ') }} DZD
                    </div>
                </div>
            </div>
            @elseif($order->payment_status === 'paid')
            <div class="amount-grid">
                <div class="amount-box">
                    <div class="amount-label">Montant total</div>
                    <div class="amount-value">{{ number_format($order->total_amount ?? 0, 0, ',', ' ') }} DZD</div>
                </div>
            </div>
            @endif
        </div>

        {{-- ── REMARQUES ── --}}
        <div class="section" style="margin-top: 16px;">
            <div class="section-header">Remarques</div>
            <div class="notes-lines">
                @if($order->notes)
                    <div style="font-size: 10px; color: #111; padding: 4px; border-bottom: 1px dashed #ccc;">{{ $order->notes }}</div>
                @else
                    <div class="note-line"></div>
                    <div class="note-line"></div>
                    <div class="note-line"></div>
                @endif
            </div>
        </div>

        {{-- ── SIGNATURES ── --}}
        <div class="signature-row">
            <div class="sig-block">
                <span class="sig-label">Signature de l'agent</span>
                <div class="sig-line"></div>
            </div>
            <div class="sig-block">
                <span class="sig-label">Signature du client</span>
                <div class="sig-line"></div>
            </div>
        </div>

        {{-- ── FOOTER ── --}}
        <div class="footer-container">
            <div class="footer-amber-bar"></div>
            <div class="footer">
                <div class="footer-agency">Bureau Visa Alger — BVA</div>
                <div class="footer-info">
                    {{ config('bva.address', 'Lot 15 Coopérative El Boustane, Birkhadem, Alger') }}  |  {{ config('bva.phone', '0550 00 00 00') }}  |  {{ config('bva.email', 'contact@bureauvisaalger.com') }}<br>
                    Ce reçu est généré automatiquement et fait foi de paiement.
                </div>
            </div>
        </div>

    </div>{{-- end .content --}}
</div>{{-- end .page --}}

</body>
</html>
