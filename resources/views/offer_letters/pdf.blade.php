<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $offer->document_title ?: 'PENAWARAN HARGA' }} - {{ $offer->letter_number }}</title>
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
            font-size: 9.6pt;
            color: #1f2937;
            line-height: 1.48;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat PT. Atlantik Perkasa Abadi (diambil dari template resmi) */
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .letterhead-logo-cell {
            width: 74px;
            vertical-align: middle;
            padding-right: 4px;
        }
        .letterhead-logo-img {
            width: 68px;
            height: 66px;
            display: block;
        }
        .letterhead-text-cell {
            text-align: center;
            vertical-align: middle;
        }
        .company-name {
            font-size: 20.5pt;
            font-weight: bold;
            color: #6b3f8a;
            letter-spacing: 0.4px;
            line-height: 1.08;
            text-transform: uppercase;
        }
        .company-tagline {
            font-size: 11pt;
            font-weight: bold;
            color: #6b3f8a;
            letter-spacing: 0.6px;
            margin-top: 2px;
            text-transform: uppercase;
        }
        .company-contact {
            font-size: 8.6pt;
            font-weight: bold;
            color: #6b3f8a;
            margin-top: 3px;
        }
        .letterhead-rule-top {
            border-top: 2.5px solid #6b3f8a;
            margin-top: 4px;
            margin-bottom: 2px;
        }
        .letterhead-rule-bottom {
            border-top: 1px solid #6b3f8a;
            margin-bottom: 14px;
        }

        /* Judul Surat Editorial */
        .title-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .doc-title-main {
            font-size: 16pt;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            text-align: right;
            line-height: 1.15;
        }
        .doc-category-tag {
            display: inline-block;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6b3f8a;
            background-color: #f5f0fa;
            border: 1px solid #d8c5e8;
            padding: 3px 9px;
            border-radius: 4px;
        }

        /* Layout 2 Kolom (Sidebar Kiri Meta + Isi Surat Kanan) */
        .layout-table {
            width: 100%;
            border-collapse: collapse;
        }
        .layout-table > tbody > tr > td {
            vertical-align: top;
        }
        .left-col {
            width: 28%;
            padding-right: 16px;
            font-size: 8.8pt;
            line-height: 1.45;
            color: #374151;
        }
        .right-col {
            width: 72%;
            padding-left: 6px;
        }

        .recipient-block {
            margin-bottom: 10px;
        }
        .recipient-name {
            font-weight: bold;
            color: #111827;
            font-size: 9.4pt;
        }
        .recipient-title {
            font-weight: bold;
            color: #374151;
            font-size: 8.8pt;
            margin-top: 1px;
        }
        .recipient-address {
            margin-top: 4px;
            color: #4b5563;
            font-size: 8.5pt;
        }

        .accent-divider {
            border-top: 2px solid #8a56ac;
            width: 72%;
            margin: 10px 0;
        }
        .meta-item {
            margin-bottom: 7px;
        }
        .meta-label {
            font-size: 8pt;
            font-weight: bold;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .meta-value {
            font-size: 8.8pt;
            color: #111827;
            font-weight: normal;
            margin-top: 1px;
        }
        .meta-value-mono {
            font-family: monospace;
            font-weight: bold;
            color: #6b3f8a;
            font-size: 8.6pt;
        }

        /* Konten Kanan */
        .salutation {
            margin: 0 0 8px 0;
            font-weight: bold;
            color: #111827;
        }
        .paragraph {
            margin: 0 0 11px 0;
            text-align: justify;
            color: #1f2937;
        }

        /* Tabel Penawaran (Gaya Header Gelap Rapi) */
        .offer-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 10px 0;
        }
        .offer-table thead th {
            background-color: #2f3136;
            color: #ffffff;
            font-size: 8.6pt;
            font-weight: bold;
            padding: 7px 8px;
            text-align: left;
            border: 1px solid #2f3136;
        }
        .offer-table tbody td {
            padding: 7px 8px;
            border-bottom: 1px solid #cbd5e1;
            font-size: 9pt;
            vertical-align: middle;
            color: #111827;
        }
        .offer-table tbody tr:last-child td {
            border-bottom: 1.5px solid #2f3136;
        }
        .col-no {
            width: 8%;
            text-align: center !important;
        }
        .col-desc {
            width: 47%;
            text-align: left !important;
        }
        .col-price {
            width: 25%;
            text-align: right !important;
            white-space: nowrap;
            font-weight: bold;
        }
        .col-unit {
            width: 20%;
            text-align: center !important;
        }
        .item-spec {
            font-size: 7.9pt;
            color: #6b7280;
            margin-top: 2px;
        }
        .total-row td {
            background-color: #f5f0fa;
            font-weight: bold;
            color: #4c2368 !important;
            border-top: 1.5px solid #6b3f8a;
            border-bottom: 1.5px solid #6b3f8a !important;
        }

        .terbilang-box {
            background-color: #faf7fd;
            border: 1px dashed #8a56ac;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 8.6pt;
            font-style: italic;
            color: #3b1c52;
        }
        .notes-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 10px;
            font-size: 8.3pt;
            color: #475569;
        }

        /* Blok Tanda Tangan Digital berbasis Barcode / QR Verifikasi */
        .sig-block {
            margin-top: 14px;
            page-break-inside: avoid;
            font-size: 9.2pt;
            line-height: 1.38;
        }
        .sig-qr-table {
            border-collapse: collapse;
            margin: 8px 0 8px 0;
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
            width: 68px;
            height: 68px;
            display: block;
        }
        .qr-meta-cell {
            padding-left: 10px;
            vertical-align: middle;
        }
        .qr-badge {
            display: inline-block;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #047857;
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 2px 7px;
            border-radius: 3px;
            margin-bottom: 3px;
        }
        .qr-desc {
            font-size: 7.4pt;
            color: #4b5563;
            line-height: 1.35;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            color: #111827;
        }
        .sig-role {
            font-weight: bold;
            color: #374151;
            font-size: 8.8pt;
        }
        .sig-company {
            color: #6b3f8a;
            font-weight: bold;
            font-size: 8.5pt;
        }

        /* Bottom Footer Bar (Fixed at Bottom Edge of Page) */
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
                <div class="company-name">{{ \App\Models\OfferLetter::DEFAULT_COMPANY_NAME }}</div>
                <div class="company-tagline">{{ \App\Models\OfferLetter::DEFAULT_COMPANY_TAGLINE }}</div>
                <div class="company-contact">{{ \App\Models\OfferLetter::DEFAULT_COMPANY_CONTACT }}</div>
            </td>
        </tr>
    </table>
    <div class="letterhead-rule-top"></div>
    <div class="letterhead-rule-bottom"></div>

    <!-- JUDUL SURAT & KATEGORI -->
    <table class="title-row">
        <tr>
            <td style="width: 45%; vertical-align: middle;">
                <span class="doc-category-tag">{{ $offer->category_label }}</span>
            </td>
            <td style="width: 55%; vertical-align: middle;">
                <div class="doc-title-main">{{ $offer->document_title ?: 'PENAWARAN HARGA' }}</div>
            </td>
        </tr>
    </table>

    <!-- KONTEN 2 KOLOM EDITORIAL -->
    <table class="layout-table">
        <tbody>
            <tr>
                <!-- Sidebar Kiri: Tujuan, Tanggal, Nomor, Lampiran, Perihal -->
                <td class="left-col">
                    <div class="recipient-block">
                        <div>Kepada Yth.</div>
                        <div class="recipient-name">{{ $offer->recipient_name }}</div>
                        @if(filled($offer->recipient_title))
                            <div class="recipient-title">{{ $offer->recipient_title }}</div>
                        @endif
                        @if(filled($offer->recipient_address))
                            <div class="recipient-address">{!! nl2br(e($offer->recipient_address)) !!}</div>
                        @endif
                    </div>

                    <div class="accent-divider"></div>

                    <div class="meta-item">
                        <div class="meta-label">Tanggal Surat</div>
                        <div class="meta-value">{{ $offer->letter_city }}, {{ format_id_full_date($offer->letter_date) }}</div>
                    </div>

                    <div class="accent-divider"></div>

                    <div class="meta-item">
                        <div class="meta-label">Nomor</div>
                        <div class="meta-value meta-value-mono">{{ $offer->letter_number }}</div>
                    </div>

                    <div class="meta-item">
                        <div class="meta-label">Lampiran</div>
                        <div class="meta-value">{{ $offer->attachment ?: '-' }}</div>
                    </div>

                    <div class="meta-item">
                        <div class="meta-label">Perihal</div>
                        <div class="meta-value" style="font-weight: bold;">{{ $offer->subject }}</div>
                    </div>
                </td>

                <!-- Kolom Kanan: Isi Surat, Tabel Penawaran, Penutup & TTD + QR -->
                <td class="right-col">
                    <p class="salutation">Dengan hormat,</p>

                    <p class="paragraph">{!! nl2br(e($offer->opening_paragraph)) !!}</p>

                    <!-- Tabel Rincian Penawaran -->
                    <table class="offer-table">
                        <thead>
                            <tr>
                                <th class="col-no">No</th>
                                <th class="col-desc">Uraian Penawaran</th>
                                <th class="col-price" style="font-family: Helvetica, Arial, sans-serif;">Harga Penawaran</th>
                                <th class="col-unit">Unit / Satuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($offer->items as $idx => $item)
                                <tr>
                                    <td class="col-no">{{ $idx + 1 }}</td>
                                    <td class="col-desc">
                                        <strong>{{ $item->description }}</strong>
                                        @if(filled($item->specification))
                                            <div class="item-spec">{{ $item->specification }}</div>
                                        @endif
                                    </td>
                                    <td class="col-price">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                                    <td class="col-unit">{{ $item->unit_label ?: '-' }}</td>
                                </tr>
                            @endforeach

                            @if($offer->show_total_row)
                                <tr class="total-row">
                                    <td colspan="2" style="text-align: center; text-transform: uppercase;">Total Nilai Penawaran</td>
                                    <td class="col-price">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
                                    <td class="col-unit">{{ $offer->items->count() }} Item</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                    @if($offer->show_total_row && $totalAmount > 0)
                        <div class="terbilang-box">
                            <strong>Terbilang:</strong> {{ $terbilang }}
                        </div>
                    @endif

                    @if(filled($offer->notes))
                        <div class="notes-box">
                            <strong>Catatan / Ketentuan Penawaran:</strong><br>
                            {!! nl2br(e($offer->notes)) !!}
                        </div>
                    @endif

                    <p class="paragraph">{!! nl2br(e($offer->closing_paragraph)) !!}</p>

                    <!-- Tanda Tangan Digital (QR Code Verifikasi Keaslian) -->
                    <div class="sig-block">
                        <div>Hormat kami,</div>

                        @if(!empty($qrCodeUrl))
                            <table class="sig-qr-table">
                                <tr>
                                    <td>
                                        <div class="qr-frame">
                                            <img src="{{ $qrCodeUrl }}" class="qr-img" alt="QR Code Verifikasi Keaslian Surat">
                                        </div>
                                    </td>
                                    <td class="qr-meta-cell">
                                        <div class="qr-badge">Ditandatangani Secara Digital</div>
                                        <div class="qr-desc">
                                            Pindai barcode QR ini untuk memverifikasi<br>
                                            keaslian &amp; keabsahan surat pada server resmi.
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        @endif

                        <div class="sig-name">{{ strtoupper($offer->signer_name) }}</div>
                        <div class="sig-role">{{ $offer->signer_short_title }}</div>
                        <div class="sig-company">{{ \App\Models\OfferLetter::DEFAULT_COMPANY_NAME }}</div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Bottom Dark Corporate Strip -->
    <div class="page-footer">
        <table class="footer-bar-table">
            <tr>
                <td style="width: 41%;">{{ \App\Models\OfferLetter::DEFAULT_COMPANY_ADDRESS }}</td>
                <td style="width: 39%; white-space: nowrap;">Telp / WA: {{ \App\Models\OfferLetter::DEFAULT_COMPANY_PHONE }}</td>
                <td style="width: 20%; text-align: right; color: #cbd5e1; white-space: nowrap;">{{ $offer->letter_number }}</td>
                <td class="footer-accent">&nbsp;</td>
            </tr>
        </table>
    </div>

</body>
</html>
