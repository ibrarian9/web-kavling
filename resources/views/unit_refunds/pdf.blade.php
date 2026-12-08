<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Refund Unit - {{ $refund->refund_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 11mm 15mm 20mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.2pt;
            color: #1f2937;
            line-height: 1.44;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat Resmi PT. Atlantik Perkasa Abadi */
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .letterhead-logo-cell {
            width: 62px;
            vertical-align: middle;
            padding-right: 6px;
        }
        .letterhead-logo-img {
            width: 54px;
            height: 52px;
            display: block;
        }
        .letterhead-text-cell {
            text-align: center;
            vertical-align: middle;
        }
        .company-name {
            font-size: 20pt;
            font-weight: bold;
            color: #6b3f8a;
            letter-spacing: 0.4px;
            line-height: 1.08;
            text-transform: uppercase;
        }
        .company-tagline {
            font-size: 10.6pt;
            font-weight: bold;
            color: #6b3f8a;
            letter-spacing: 0.8px;
            margin-top: 3px;
            text-transform: uppercase;
        }
        .letterhead-rule-top {
            border-top: 2.5px solid #6b3f8a;
            margin-top: 4px;
            margin-bottom: 2px;
        }
        .letterhead-rule-bottom {
            border-top: 1px solid #6b3f8a;
            margin-bottom: 12px;
        }

        /* Header Judul Dokumen */
        .doc-header {
            text-align: center;
            margin-bottom: 12px;
        }
        .doc-badge {
            display: inline-block;
            font-size: 7.4pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #9f1239;
            background-color: #fff1f2;
            border: 1px solid #fecdd3;
            padding: 2px 9px;
            border-radius: 4px;
            margin-bottom: 5px;
        }
        .doc-title {
            font-size: 13.5pt;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .doc-number {
            font-size: 9pt;
            font-weight: bold;
            color: #6b3f8a;
            font-family: monospace;
            margin-top: 3px;
        }
        .doc-date {
            font-size: 8.6pt;
            color: #4b5563;
            margin-top: 2px;
        }

        .intro-text {
            margin: 0 0 10px 0;
            text-align: justify;
        }

        /* Kartu 2 Kolom: Data Unit & Data Konsumen */
        .info-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 10px -8px;
        }
        .info-card {
            width: 50%;
            vertical-align: top;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            padding: 8px 10px;
            background-color: #f9fafb;
        }
        .info-card-title {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b3f8a;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .kv-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kv-table td {
            padding: 2px 0;
            font-size: 8.5pt;
            vertical-align: top;
        }
        .kv-label {
            width: 40%;
            color: #6b7280;
            font-weight: bold;
        }
        .kv-sep {
            width: 5%;
            color: #9ca3af;
        }
        .kv-val {
            width: 55%;
            color: #111827;
            font-weight: bold;
        }

        /* Tabel Rincian Dana Refund */
        .section-heading {
            font-size: 8.3pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #374151;
            margin: 8px 0 5px 0;
        }
        .finance-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .finance-table thead th {
            background-color: #2f3136;
            color: #ffffff;
            font-size: 8.4pt;
            font-weight: bold;
            padding: 6px 10px;
            text-align: left;
            border: 1px solid #2f3136;
        }
        .finance-table tbody td {
            padding: 6px 10px;
            border-bottom: 1px solid #cbd5e1;
            font-size: 8.9pt;
            color: #111827;
        }
        .col-amount {
            text-align: right !important;
            white-space: nowrap;
            font-weight: bold;
        }
        .deduction-text {
            color: #be123c !important;
        }
        .total-row td {
            background-color: #f5f0fa;
            font-weight: bold;
            color: #4c2368 !important;
            font-size: 9.6pt;
            border-top: 1.5px solid #6b3f8a;
            border-bottom: 1.5px solid #6b3f8a !important;
        }

        .terbilang-box {
            background-color: #faf7fd;
            border: 1px dashed #8a56ac;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 10px;
            font-size: 8.5pt;
            font-style: italic;
            color: #3b1c52;
        }

        /* Kotak Alasan & Pencairan */
        .detail-box {
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            border-radius: 5px;
            padding: 8px 10px;
            margin-bottom: 10px;
            font-size: 8.5pt;
        }
        .detail-row {
            margin-bottom: 4px;
        }
        .detail-row:last-child {
            margin-bottom: 0;
        }
        .legal-note {
            font-size: 8.4pt;
            color: #374151;
            text-align: justify;
            margin: 0 0 12px 0;
        }

        /* Blok Tanda Tangan Pihak Pertama (QR) & Pihak Kedua (Konsumen) */
        .sig-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            page-break-inside: avoid;
        }
        .sig-grid > tbody > tr > td {
            vertical-align: top;
        }
        .sig-left {
            width: 56%;
            padding-right: 12px;
        }
        .sig-right {
            width: 44%;
            text-align: center;
            padding-left: 12px;
        }
        .sig-party {
            font-size: 8.5pt;
            font-weight: bold;
            color: #374151;
            margin-bottom: 6px;
        }
        .sig-qr-table {
            border-collapse: collapse;
            margin: 4px 0 6px 0;
        }
        .sig-qr-table td {
            vertical-align: middle;
        }
        .qr-frame {
            border: 1.2px solid #cbd5e1;
            border-radius: 6px;
            padding: 4px;
            background-color: #ffffff;
            display: inline-block;
        }
        .qr-img {
            width: 64px;
            height: 64px;
            display: block;
        }
        .qr-meta-cell {
            padding-left: 8px;
        }
        .qr-badge {
            display: inline-block;
            font-size: 6.7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #047857;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 2px 6px;
            border-radius: 3px;
            margin-bottom: 3px;
        }
        .qr-desc {
            font-size: 7.1pt;
            color: #4b5563;
            line-height: 1.32;
        }
        .sig-space-buyer {
            height: 76px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            color: #111827;
            font-size: 9pt;
        }
        .sig-role {
            font-weight: bold;
            color: #374151;
            font-size: 8.3pt;
        }
        .sig-company {
            color: #6b3f8a;
            font-weight: bold;
            font-size: 8.1pt;
        }

        /* Bottom Dark Corporate Strip */
        .page-footer {
            position: fixed;
            bottom: -20mm;
            left: -15mm;
            right: -15mm;
            height: 14mm;
            background-color: #2f3136;
            color: #e5e7eb;
            font-size: 7.4pt;
        }
        .footer-bar-table {
            width: 100%;
            height: 14mm;
            border-collapse: collapse;
        }
        .footer-bar-table td {
            height: 14mm;
            vertical-align: middle;
            padding: 0 12px;
        }
        .footer-accent {
            width: 16mm;
            height: 14mm;
            background-color: #6b3f8a;
            padding: 0 !important;
        }
    </style>
</head>
<body>

    <!-- KOP SURAT PT. ATLANTIK PERKASA ABADI -->
    <table class="letterhead-table">
        <tr>
            <td class="letterhead-logo-cell">
                <img src="{{ $logoDataUri }}" class="letterhead-logo-img" alt="Logo PT. Atlantik Perkasa Abadi">
            </td>
            <td class="letterhead-text-cell">
                <div class="company-name">{{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }}</div>
                <div class="company-tagline">{{ \App\Models\UnitRefund::DEFAULT_COMPANY_TAGLINE }}</div>
            </td>
        </tr>
    </table>
    <div class="letterhead-rule-top"></div>
    <div class="letterhead-rule-bottom"></div>

    <!-- JUDUL & NOMOR SURAT REFUND -->
    <div class="doc-header">
        <div class="doc-badge">Berita Acara Pembatalan &amp; Refund Unit</div>
        <h1 class="doc-title">SURAT PEMBATALAN &amp; PENGEMBALIAN DANA (REFUND)</h1>
        <div class="doc-number">Nomor: {{ $refund->refund_number }}</div>
        <div class="doc-date">{{ $refund->letter_city }}, {{ format_id_full_date($refund->refund_date) }}</div>
    </div>

    <p class="intro-text">
        Pada hari ini, <strong>{{ format_id_day_date($refund->refund_date) }}</strong>, manajemen <strong>{{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }}</strong> menerbitkan Surat Pembatalan &amp; Pengembalian Dana (Refund) sebagai bukti resmi pembatalan pemesanan/pembelian unit properti serta pengembalian dana kepada pihak konsumen dengan rincian sebagai berikut:
    </p>

    <!-- DATA UNIT & DATA KONSUMEN -->
    <table class="info-grid">
        <tr>
            <td class="info-card">
                <div class="info-card-title">Data Unit Properti</div>
                <table class="kv-table">
                    <tr>
                        <td class="kv-label">Proyek</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val">{{ $refund->project?->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Kode / Blok Unit</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val">Unit {{ $refund->unit?->code ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Kategori / Tipe</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val">{{ ucfirst((string) ($refund->unit?->category ?? 'Kavling')) }}{{ $refund->unit?->type ? ' (' . $refund->unit->type . ')' : '' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Luas Tanah</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val">{{ $refund->unit?->land_area ? rtrim(rtrim(number_format((float) $refund->unit->land_area, 2, ',', '.'), '0'), ',') . ' m²' : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Status Unit</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val">{{ $refund->previous_status_label }} &rsaquo; Tersedia</td>
                    </tr>
                    @if($refund->officialDocument)
                        <tr>
                            <td class="kv-label">Ref. No. SPP</td>
                            <td class="kv-sep">:</td>
                            <td class="kv-val" style="font-family: monospace; font-size: 7.8pt;">{{ $refund->officialDocument->document_number }}</td>
                        </tr>
                    @endif
                </table>
            </td>

            <td class="info-card">
                <div class="info-card-title">Data Konsumen Penerima Refund</div>
                <table class="kv-table">
                    <tr>
                        <td class="kv-label">Nama Lengkap</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val">{{ $refund->buyer_name }}</td>
                    </tr>
                    @if(filled($refund->buyer_nik))
                        <tr>
                            <td class="kv-label">NIK / No. KTP</td>
                            <td class="kv-sep">:</td>
                            <td class="kv-val" style="font-family: monospace;">{{ $refund->buyer_nik }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="kv-label">No. Telepon / WA</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val">{{ $refund->buyer_phone ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Alamat</td>
                        <td class="kv-sep">:</td>
                        <td class="kv-val" style="font-weight: normal;">{{ $refund->buyer_address ?: '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- RINCIAN PERHITUNGAN DANA REFUND -->
    <div class="section-heading">Rincian Perhitungan Dana Pengembalian (Refund)</div>
    <table class="finance-table">
        <thead>
            <tr>
                <th style="width: 70%;">Keterangan Komponen Dana</th>
                <th style="width: 30%; text-align: right;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Pembayaran Konsumen yang Masuk (Booking / DP / Cicilan)</td>
                <td class="col-amount">Rp {{ number_format((float) $refund->total_paid_amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Potongan Biaya Administrasi / Pembatalan</td>
                <td class="col-amount deduction-text">- Rp {{ number_format((float) $refund->deduction_amount, 0, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td style="text-transform: uppercase;">Total Dana Dikembalikan (Refund Bersih)</td>
                <td class="col-amount">Rp {{ number_format((float) $refund->refund_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @if((float) $refund->refund_amount > 0)
        <div class="terbilang-box">
            <strong>Terbilang:</strong> {{ $terbilang }}
        </div>
    @endif

    <!-- METODE PENCAIRAN & ALASAN -->
    <div class="detail-box">
        <div class="detail-row">
            <strong>Metode Pengembalian:</strong> {{ $refund->refund_method }}
            @if($refund->refund_method === 'Transfer Bank' && (filled($refund->bank_name) || filled($refund->account_number)))
                &mdash;
                {{ $refund->bank_name ?: 'Bank' }}
                @if(filled($refund->account_number))
                    No. Rek: <span style="font-family: monospace; font-weight: bold;">{{ $refund->account_number }}</span>
                @endif
                @if(filled($refund->account_holder))
                    a.n. <strong>{{ $refund->account_holder }}</strong>
                @endif
            @endif
        </div>
        @if($refund->estimated_refund_label)
            <div class="detail-row">
                <strong>Estimasi Pengembalian:</strong> {{ $refund->estimated_refund_label }}
            </div>
        @endif
        <div class="detail-row">
            <strong>Alasan Pembatalan / Refund:</strong> {{ $refund->reason }}
        </div>
    </div>

    <p class="legal-note">
        {!! nl2br(e($refund->notes ?: \App\Models\UnitRefund::defaultNotes())) !!}
    </p>

    <!-- TANDA TANGAN PIHAK PERTAMA (QR DIGITAL) & PIHAK KEDUA (KONSUMEN) -->
    <table class="sig-grid">
        <tbody>
            <tr>
                <td class="sig-left">
                    <div class="sig-party">Pihak Pertama (Penerbit Surat),</div>
                    @if(!empty($qrCodeUrl))
                        <table class="sig-qr-table">
                            <tr>
                                <td>
                                    <div class="qr-frame">
                                        <img src="{{ $qrCodeUrl }}" class="qr-img" alt="QR Code Verifikasi Keaslian Surat Refund">
                                    </div>
                                </td>
                                <td class="qr-meta-cell">
                                    <div class="qr-badge">Ditandatangani Secara Digital</div>
                                    <div class="qr-desc">
                                        Pindai barcode QR ini untuk memverifikasi<br>
                                        keaslian surat refund di server resmi.
                                    </div>
                                </td>
                            </tr>
                        </table>
                    @endif
                    <div class="sig-name">{{ strtoupper($refund->signer_name) }}</div>
                    <div class="sig-role">{{ $refund->signer_short_title }}</div>
                    <div class="sig-company">{{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }}</div>
                </td>

                <td class="sig-right">
                    <div class="sig-party">Pihak Kedua (Penerima Refund),</div>
                    <div class="sig-space-buyer"></div>
                    <div class="sig-name">{{ strtoupper($refund->buyer_name) }}</div>
                    <div class="sig-role">Konsumen / Penerima Dana</div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Bottom Dark Corporate Strip -->
    <div class="page-footer">
        <table class="footer-bar-table">
            <tr>
                <td style="width: 68%; font-weight: bold; letter-spacing: 0.4px;">{{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }} &bull; {{ \App\Models\UnitRefund::DEFAULT_COMPANY_TAGLINE }}</td>
                <td style="width: 32%; text-align: right; color: #cbd5e1; white-space: nowrap;">{{ $refund->refund_number }}</td>
                <td class="footer-accent">&nbsp;</td>
            </tr>
        </table>
    </div>

</body>
</html>
