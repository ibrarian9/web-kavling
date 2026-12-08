<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Pembayaran - {{ $receipt->receipt_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 20mm 15mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.4pt;
            color: #1f2937;
            line-height: 1.46;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Resmi */
        .letterhead-table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .letterhead-logo-cell { width: 62px; vertical-align: middle; padding-right: 6px; }
        .letterhead-logo-img { width: 54px; height: 52px; display: block; }
        .letterhead-text-cell { text-align: center; vertical-align: middle; }
        .company-name { font-size: 20pt; font-weight: bold; color: #6b3f8a; letter-spacing: 0.4px; line-height: 1.08; text-transform: uppercase; }
        .company-tagline { font-size: 10.6pt; font-weight: bold; color: #6b3f8a; letter-spacing: 0.8px; margin-top: 3px; text-transform: uppercase; }
        .letterhead-rule-top { border-top: 2.5px solid #6b3f8a; margin-top: 4px; margin-bottom: 2px; }
        .letterhead-rule-bottom { border-top: 1px solid #6b3f8a; margin-bottom: 14px; }

        /* Judul & Nomor Kwitansi */
        .doc-meta-table { width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #e5e7eb; margin-bottom: 14px; }
        .doc-meta-table td { vertical-align: top; padding-bottom: 10px; }
        .doc-title { font-size: 15pt; font-weight: bold; color: #111827; text-transform: uppercase; letter-spacing: 0.5px; margin: 0; }
        .doc-category { font-size: 8.8pt; color: #4b5563; font-weight: bold; margin-top: 3px; }
        .doc-number { font-size: 9.6pt; font-weight: bold; color: #6b3f8a; font-family: monospace; text-align: right; }
        .doc-date { font-size: 8.6pt; color: #4b5563; text-align: right; margin-top: 3px; }

        /* Tabel Field Kwitansi */
        .receipt-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .receipt-table td { padding: 8px 6px; vertical-align: top; border-bottom: 1px solid #e5e7eb; font-size: 9.4pt; }
        .rcp-label { width: 32%; color: #4b5563; font-weight: bold; }
        .rcp-sep { width: 3%; color: #9ca3af; }
        .rcp-val { width: 65%; color: #111827; }
        .rcp-party-name { font-size: 10.6pt; font-weight: bold; color: #111827; }
        .rcp-sub { font-size: 8.4pt; color: #6b7280; margin-top: 2px; }

        .terbilang-box {
            background-color: #faf7fd;
            border: 1px dashed #8a56ac;
            border-radius: 4px;
            padding: 7px 10px;
            font-size: 9.2pt;
            font-style: italic;
            font-weight: bold;
            color: #3b1c52;
        }

        /* Kotak Nominal Besar */
        .amount-banner {
            width: 100%;
            border-collapse: collapse;
            background-color: #f5f0fa;
            border: 2px solid #6b3f8a;
            border-radius: 6px;
            margin-bottom: 14px;
        }
        .amount-banner td { padding: 11px 14px; vertical-align: middle; }
        .amount-banner-label { font-size: 9pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #4c2368; }
        .amount-banner-value { font-size: 15.5pt; font-weight: bold; font-family: monospace; color: #4c2368; text-align: right; white-space: nowrap; }

        .notes-box {
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            border-radius: 5px;
            padding: 8px 10px;
            margin-bottom: 14px;
            font-size: 8.6pt;
            color: #374151;
        }

        /* Tanda Tangan Dual */
        .sig-grid { width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid; }
        .sig-grid > tbody > tr > td { vertical-align: top; }
        .sig-left { width: 56%; padding-right: 12px; }
        .sig-left-full { width: 100%; padding-right: 0; }
        .sig-right { width: 44%; text-align: center; padding-left: 12px; }
        .sig-party { font-size: 8.8pt; font-weight: bold; color: #374151; margin-bottom: 6px; }
        .sig-qr-table { border-collapse: collapse; margin: 4px 0 8px 0; }
        .sig-qr-table td { vertical-align: middle; }
        .qr-frame { border: 1.2px solid #cbd5e1; border-radius: 6px; padding: 4px; background-color: #ffffff; display: inline-block; }
        .qr-img { width: 66px; height: 66px; display: block; }
        .qr-meta-cell { padding-left: 8px; }
        .qr-badge { display: inline-block; font-size: 6.8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: #047857; background-color: #ecfdf5; border: 1px solid #a7f3d0; padding: 2px 6px; border-radius: 3px; margin-bottom: 3px; }
        .qr-desc { font-size: 7.2pt; color: #4b5563; line-height: 1.35; }
        .sig-space-right { height: 78px; }
        .sig-name { font-weight: bold; text-decoration: underline; text-transform: uppercase; color: #111827; font-size: 9.2pt; }
        .sig-role { font-weight: bold; color: #374151; font-size: 8.4pt; }
        .sig-company { color: #6b3f8a; font-weight: bold; font-size: 8.2pt; }

        /* Footer Corporate Strip */
        .page-footer { position: fixed; bottom: -20mm; left: -15mm; right: -15mm; height: 14mm; background-color: #2f3136; color: #e5e7eb; font-size: 7.4pt; }
        .footer-bar-table { width: 100%; height: 14mm; border-collapse: collapse; }
        .footer-bar-table td { height: 14mm; vertical-align: middle; padding: 0 12px; }
        .footer-accent { width: 16mm; height: 14mm; background-color: #6b3f8a; padding: 0 !important; }
    </style>
</head>
<body>
    <table class="letterhead-table">
        <tr>
            <td class="letterhead-logo-cell">
                <img src="{{ $logoDataUri }}" class="letterhead-logo-img" alt="Logo PT. Atlantik Perkasa Abadi">
            </td>
            <td class="letterhead-text-cell">
                <div class="company-name">{{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_NAME }}</div>
                <div class="company-tagline">{{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_TAGLINE }}</div>
            </td>
        </tr>
    </table>
    <div class="letterhead-rule-top"></div>
    <div class="letterhead-rule-bottom"></div>

    <table class="doc-meta-table">
        <tr>
            <td style="width: 58%;">
                <h1 class="doc-title">KWITANSI PEMBAYARAN</h1>
                <div class="doc-category">{{ $receipt->category_label }}</div>
            </td>
            <td style="width: 42%;">
                <div class="doc-number">No. {{ $receipt->receipt_number }}</div>
                <div class="doc-date">{{ $receipt->receipt_city }}, {{ format_id_full_date($receipt->receipt_date) }}</div>
            </td>
        </tr>
    </table>

    <table class="receipt-table">
        <tr>
            <td class="rcp-label">{{ $receipt->type_label }}</td>
            <td class="rcp-sep">:</td>
            <td class="rcp-val">
                <div class="rcp-party-name">{{ $receipt->party_name }}</div>
                @if(filled($receipt->party_phone) || filled($receipt->party_address))
                    <div class="rcp-sub">
                        {{ $receipt->party_phone ?: '' }}
                        @if(filled($receipt->party_phone) && filled($receipt->party_address)) &bull; @endif
                        {{ $receipt->party_address ?: '' }}
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td class="rcp-label">Uang Sejumlah</td>
            <td class="rcp-sep">:</td>
            <td class="rcp-val">
                <div class="terbilang-box">{{ $terbilang }}</div>
            </td>
        </tr>
        <tr>
            <td class="rcp-label">Untuk Pembayaran</td>
            <td class="rcp-sep">:</td>
            <td class="rcp-val">
                <div style="font-weight: bold;">{!! nl2br(e($receipt->payment_for)) !!}</div>
                @if($receipt->project || $receipt->unit)
                    <div class="rcp-sub">
                        @if($receipt->project) Proyek: <strong>{{ $receipt->project->name }}</strong> @endif
                        @if($receipt->project && $receipt->unit) &bull; @endif
                        @if($receipt->unit) Unit: <strong style="font-family: monospace;">{{ $receipt->unit->code }}</strong> @endif
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td class="rcp-label">Metode Pembayaran</td>
            <td class="rcp-sep">:</td>
            <td class="rcp-val">
                <strong>{{ $receipt->payment_method }}</strong>
                @if(filled($receipt->bank_name))
                    &mdash; {{ $receipt->bank_name }}
                @endif
                @if(filled($receipt->reference_no))
                    (Ref: <span style="font-family: monospace; font-weight: bold;">{{ $receipt->reference_no }}</span>)
                @endif
            </td>
        </tr>
    </table>

    <table class="amount-banner">
        <tr>
            <td class="amount-banner-label">Jumlah Pembayaran</td>
            <td class="amount-banner-value">Rp {{ number_format((float) $receipt->amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if(filled($receipt->notes))
        <div class="notes-box">
            <strong>Catatan:</strong> {!! nl2br(e($receipt->notes)) !!}
        </div>
    @endif

    @php
        $showRecipientSignature = (bool) ($receipt->show_signature ?? false);
    @endphp
    <table class="sig-grid">
        <tbody>
            <tr>
                <td class="sig-left {{ $showRecipientSignature ? '' : 'sig-left-full' }}">
                    <div class="sig-party">
                        {{ $receipt->type === 'keluar' ? 'Pihak Pembayar (Perusahaan),' : 'Penerima Pembayaran (Perusahaan),' }}
                    </div>
                    @if(!empty($qrCodeUrl))
                        <table class="sig-qr-table">
                            <tr>
                                <td>
                                    <div class="qr-frame">
                                        <img src="{{ $qrCodeUrl }}" class="qr-img" alt="QR Code Verifikasi Kwitansi">
                                    </div>
                                </td>
                                <td class="qr-meta-cell">
                                    <div class="qr-badge">Terverifikasi Secara Digital</div>
                                    <div class="qr-desc">
                                        Pindai barcode QR ini untuk memverifikasi<br>
                                        keaslian kwitansi pembayaran di server resmi.
                                    </div>
                                </td>
                            </tr>
                        </table>
                    @endif
                    <div class="sig-name">{{ strtoupper($receipt->signer_name) }}</div>
                    <div class="sig-role">{{ $receipt->signer_short_title }}</div>
                    <div class="sig-company">{{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_NAME }}</div>
                </td>

                @if($showRecipientSignature)
                    <td class="sig-right">
                        <div class="sig-party">
                            {{ $receipt->type === 'keluar' ? 'Pihak Penerima Dana,' : 'Pihak Penyetor / Pembayar,' }}
                        </div>
                        <div class="sig-space-right"></div>
                        <div class="sig-name">{{ strtoupper($receipt->party_name) }}</div>
                        <div class="sig-role">{{ $receipt->type === 'keluar' ? 'Penerima Pembayaran' : 'Pembayar / Penyetor' }}</div>
                    </td>
                @endif
            </tr>
        </tbody>
    </table>

    <div class="page-footer">
        <table class="footer-bar-table">
            <tr>
                <td style="width: 68%; font-weight: bold; letter-spacing: 0.4px;">{{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_NAME }} &bull; {{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_TAGLINE }}</td>
                <td style="width: 32%; text-align: right; color: #cbd5e1; white-space: nowrap;">{{ $receipt->receipt_number }}</td>
                <td class="footer-accent">&nbsp;</td>
            </tr>
        </table>
    </div>
</body>
</html>

