<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $doc_title }} - {{ $receipt_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            border-bottom: 2.5px solid {{ $accent_color }};
            padding-bottom: 10px;
        }
        .header-table td {
            vertical-align: top;
            padding-bottom: 10px;
        }
        .company-title {
            font-size: 14.5pt;
            font-weight: bold;
            color: {{ $accent_color }};
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .company-sub {
            font-size: 8.5pt;
            color: #475569;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 12.5pt;
            font-weight: bold;
            text-align: right;
            color: #0f172a;
            text-transform: uppercase;
        }
        .doc-no {
            font-size: 9.5pt;
            text-align: right;
            color: {{ $accent_color }};
            font-family: monospace;
            font-weight: bold;
            margin-top: 2px;
        }
        .doc-date {
            font-size: 8.5pt;
            text-align: right;
            color: #64748b;
            margin-top: 2px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .meta-table td {
            width: 50%;
            vertical-align: top;
            padding: 10px 12px;
        }
        .meta-divider {
            border-right: 1px solid #e2e8f0;
        }
        .label {
            font-size: 8pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .value {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .sub-value {
            font-size: 8.8pt;
            color: #475569;
            margin-top: 2px;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .details-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 8.5pt;
            text-transform: uppercase;
            text-align: left;
            padding: 8px 10px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .details-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9.5pt;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .total-row td {
            background-color: {{ $accent_bg }};
            color: {{ $accent_color }};
            font-weight: bold;
            font-size: 10.5pt;
            border-top: 1.5px solid {{ $accent_color }};
            border-bottom: 1.5px solid {{ $accent_color }};
        }
        .summary-row td {
            font-size: 8.5pt;
            color: #475569;
            background-color: #f8fafc;
        }

        .terbilang-box {
            background-color: {{ $accent_bg }};
            border: 1px dashed {{ $accent_color }};
            padding: 8px 12px;
            border-radius: 5px;
            margin-bottom: 12px;
            font-style: italic;
            font-size: 9.5pt;
            color: #0f172a;
        }
        .notes-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 8px 12px;
            margin-bottom: 14px;
            font-size: 8.8pt;
            color: #334155;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
            page-break-inside: avoid;
        }
        .footer-table td {
            vertical-align: top;
            padding-top: 12px;
        }
        .auth-note {
            width: 68%;
            padding-right: 14px;
            font-size: 8.4pt;
            color: #475569;
            line-height: 1.45;
        }
        .status-pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 7.8pt;
            font-weight: bold;
            text-transform: uppercase;
            background-color: {{ $accent_bg }};
            color: {{ $accent_color }};
            border: 1px solid {{ $accent_border }};
            margin-bottom: 6px;
        }
        .qr-cell {
            width: 32%;
            text-align: right;
        }
        .qr-card {
            display: inline-block;
            text-align: center;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 8px;
            background-color: #ffffff;
        }
        .qr-img {
            width: 74px;
            height: 74px;
            display: block;
            margin: 0 auto;
        }
        .qr-label {
            font-size: 7.3pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        .qr-sub {
            font-size: 6.8pt;
            font-weight: bold;
            color: #047857;
            margin-top: 1px;
        }

        .attachment-section {
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .attachment-title {
            font-size: 8.8pt;
            font-weight: bold;
            color: #475569;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .attachment-img {
            max-width: 100%;
            max-height: 240px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            display: block;
            margin: 0 auto;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <div class="company-title">PT. ATLANTIK PERKASA ABADI</div>
                <div class="company-sub">{{ $doc_subtitle }}</div>
                <div class="company-sub">Jl. Pekanbaru - Bangkinang KM. 15, Pekanbaru, Riau</div>
            </td>
            <td style="width: 42%;">
                <div class="doc-title">{{ $doc_title }}</div>
                <div class="doc-no">No: {{ $receipt_number }}</div>
                <div class="doc-date">Tanggal: {{ format_id_full_date($transaction_date) }}</div>
            </td>
        </tr>
    </table>

    <!-- Info Box -->
    <table class="meta-table">
        <tr>
            <td class="meta-divider">
                <div class="label">{{ $party_label }}</div>
                <div class="value">{{ $party_name }}</div>
                @if(!empty($party_sub))
                    <div class="sub-value">{{ $party_sub }}</div>
                @endif
            </td>
            <td>
                <div class="label">{{ $context_label }}</div>
                <div class="value">{{ $context_title }}</div>
                @if(!empty($context_sub))
                    <div class="sub-value">{{ $context_sub }}</div>
                @endif
                <div class="sub-value">Metode: <strong>{{ $payment_method }}</strong></div>
            </td>
        </tr>
    </table>

    <!-- Details Table -->
    <table class="details-table">
        <thead>
            <tr>
                <th style="width: 72%;">Uraian Pembayaran / Transaksi</th>
                <th style="width: 28%;" class="text-right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    <td>
                        <strong>{{ $row['title'] }}</strong>
                        @if(!empty($row['sub']))
                            <br><span style="font-size: 8.4pt; color: #64748b;">{{ $row['sub'] }}</span>
                        @endif
                    </td>
                    <td class="text-right" style="font-family: monospace; font-weight: bold; white-space: nowrap;">
                        Rp {{ number_format($row['amount'], 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>{{ $amount_label }}</td>
                <td class="text-right" style="font-family: monospace; white-space: nowrap;">
                    Rp {{ number_format($amount, 0, ',', '.') }}
                </td>
            </tr>
            @if(!empty($summary_line))
                <tr class="summary-row">
                    <td colspan="2">{{ $summary_line }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <!-- Terbilang -->
    <div class="terbilang-box">
        <strong>Terbilang:</strong> {{ $terbilang }}
    </div>

    @if(!empty($notes))
        <div class="notes-box">
            <strong>Catatan:</strong> {{ $notes }}
        </div>
    @endif

    <!-- Footer & QR Verification -->
    <table class="footer-table">
        <tr>
            <td class="auth-note">
                <div class="status-pill">{{ $status_badge }}</div>
                <div>
                    <strong style="color: #0f172a;">Otorisasi &amp; Validasi Sistem:</strong><br>
                    Resi bukti pembayaran ini diterbitkan secara resmi oleh sistem keuangan PT. Atlantik Perkasa Abadi dan tercatat oleh <strong>{{ $creator_name }}</strong>.
                </div>
                <div style="margin-top: 6px; font-size: 7.8pt; color: #64748b;">
                    * Keabsahan dokumen ini terjamin secara digital tanpa memerlukan tanda tangan basah. Pindai QR Code di samping untuk memverifikasi keaslian data transaksi langsung di server perusahaan.
                </div>
            </td>
            <td class="qr-cell">
                <div class="qr-card">
                    <img src="{{ $qrCodeUrl }}" class="qr-img" alt="QR Code Verifikasi Keabsahan Resi">
                    <div class="qr-label">Scan QR Cek Keabsahan</div>
                    <div class="qr-sub">Resi Terverifikasi Sah</div>
                </div>
            </td>
        </tr>
    </table>

    @if(!empty($receiptPhotoBase64))
        <div class="attachment-section">
            <div class="attachment-title">Lampiran Foto Bukti Transfer / Nota Fisik</div>
            <img src="{{ $receiptPhotoBase64 }}" class="attachment-img" alt="Lampiran Foto Bukti Pembayaran">
        </div>
    @endif

</body>
</html>

