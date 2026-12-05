<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Standing Instruction - {{ $instruction->letter_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 15mm 10mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.8pt;
            color: #111111;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat */
        .letterhead-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .letterhead-logo-cell {
            width: 76px;
            vertical-align: middle;
            padding-right: 4px;
        }
        .letterhead-logo-img {
            width: 70px;
            height: 68px;
            display: block;
        }
        .letterhead-text-cell {
            text-align: center;
            vertical-align: middle;
        }
        .company-name {
            font-size: 21pt;
            font-weight: bold;
            color: #6b3f8a;
            letter-spacing: 0.4px;
            line-height: 1.08;
            text-transform: uppercase;
        }
        .company-tagline {
            font-size: 11.5pt;
            font-weight: bold;
            color: #6b3f8a;
            letter-spacing: 0.6px;
            margin-top: 2px;
            text-transform: uppercase;
        }
        .company-contact {
            font-size: 8.8pt;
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
            margin-bottom: 11px;
        }

        /* Judul & Nomor */
        .title-block {
            text-align: center;
            margin-bottom: 10px;
        }
        .doc-title {
            font-size: 12.5pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #000000;
        }
        .doc-number {
            font-size: 9.5pt;
            margin-top: 3px;
            color: #111111;
        }

        /* Blok Identitas & Rekening */
        .intro-label {
            margin: 0 0 4px 0;
        }
        .kv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .kv-table td {
            padding: 1.5px 0;
            vertical-align: top;
            font-size: 9.8pt;
        }
        .kv-label {
            width: 135px;
        }
        .kv-label-wide {
            width: 155px;
        }
        .kv-colon {
            width: 14px;
            text-align: center;
        }

        /* Paragraf Utama */
        .body-paragraph {
            text-align: justify;
            margin: 8px 0 10px 0;
            line-height: 1.48;
        }

        /* Judul & Tabel Konsumen Akad */
        .table-heading {
            font-size: 9.8pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 10px 0 6px 0;
            color: #000000;
        }
        .consumers-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .consumers-table th,
        .consumers-table td {
            border: 1px solid #111111;
            padding: 3.5px 6px;
            font-size: 9.2pt;
            vertical-align: middle;
        }
        .consumers-table th {
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            background-color: #ffffff;
            color: #000000;
        }
        .col-no {
            width: 6%;
            text-align: center;
        }
        .col-name {
            width: 37%;
            text-align: left;
            text-transform: uppercase;
        }
        .col-block {
            width: 14%;
            text-align: center;
        }
        .col-shm {
            width: 17%;
            text-align: center;
        }
        .col-amount {
            width: 26%;
            text-align: right;
            padding-right: 10px !important;
            white-space: nowrap;
        }
        .total-row td {
            font-weight: bold;
        }

        /* Penutup & Tanda Tangan */
        .closing-block {
            page-break-inside: avoid;
        }
        .closing-text {
            margin: 4px 0 12px 0;
        }
        .date-line {
            margin: 0 0 2px 0;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }
        .sig-table td {
            vertical-align: top;
            font-size: 9.6pt;
            line-height: 1.38;
        }
        .sig-left {
            width: 52%;
            text-align: left;
        }
        .sig-right {
            width: 48%;
            text-align: center;
        }
        .sig-space {
            height: 58px;
        }
        .sig-space-sm {
            height: 44px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            color: #000000;
        }
        .sig-bottom-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .sig-bottom-table td {
            vertical-align: bottom;
            font-size: 9.5pt;
            line-height: 1.35;
        }
        .qr-note-cell {
            width: 29%;
            text-align: left;
            font-size: 7.4pt;
            color: #475569;
            line-height: 1.35;
            padding-right: 8px;
        }
        .sig-center-cell {
            width: 42%;
            text-align: center;
            vertical-align: top !important;
        }
        .qr-box-cell {
            width: 29%;
            text-align: right;
        }
        .qr-card {
            display: inline-block;
            text-align: center;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 4px 6px;
            background-color: #ffffff;
        }
        .qr-img {
            width: 62px;
            height: 62px;
            display: block;
            margin: 0 auto;
        }
        .qr-caption {
            font-size: 6.8pt;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3px;
            line-height: 1.2;
        }
        .qr-sub {
            font-size: 6.4pt;
            font-weight: bold;
            color: #047857;
            margin-top: 1px;
        }
    </style>
</head>
<body>

    <!-- KOP SURAT -->
    <table class="letterhead-table">
        <tr>
            <td class="letterhead-logo-cell">
                <img src="{{ $logoDataUri }}" class="letterhead-logo-img" alt="Logo PT. Atlantik Perkasa Abadi">
            </td>
            <td class="letterhead-text-cell">
                <div class="company-name">PT. ATLANTIK PERKASA ABADI</div>
                <div class="company-tagline">DEVELOPER &amp; GENERAL TRADING</div>
                <div class="company-contact">Jl. Pekanbaru - Bangkinang KM. 15, Hp. 0823 8953 2416, 0857 6254 2393</div>
            </td>
        </tr>
    </table>
    <div class="letterhead-rule-top"></div>
    <div class="letterhead-rule-bottom"></div>

    <!-- JUDUL & NOMOR -->
    <div class="title-block">
        <div class="doc-title">STANDING INSTRUCTION</div>
        <div class="doc-number">No : {{ $instruction->letter_number }}</div>
    </div>

    <!-- IDENTITAS PEMBUAT SURAT (OTOMATIS DARI USER LOGIN) -->
    <p class="intro-label">Yang bertanda tangan dibawah ini :</p>
    <table class="kv-table">
        <tr>
            <td class="kv-label">Nama</td>
            <td class="kv-colon">:</td>
            <td>{{ strtoupper($instruction->signer_name) }}</td>
        </tr>
        <tr>
            <td class="kv-label">Jabatan</td>
            <td class="kv-colon">:</td>
            <td>{{ $instruction->signer_position }}</td>
        </tr>
        <tr>
            <td class="kv-label">Alamat</td>
            <td class="kv-colon">:</td>
            <td>{{ $instruction->signer_address }}</td>
        </tr>
    </table>

    <!-- PARAGRAF KUASA PEMINDAHBUKUAN -->
    <p class="body-paragraph">
        Bertindak dan mewakili dari {{ \App\Models\StandingInstruction::DEFAULT_COMPANY_NAME }} dengan ini memberikan kuasa kepada {{ $instruction->source_bank_name }} untuk melakukan pemindah bukuan dari Giro Operasional No. Rekening {{ $instruction->source_account_number }} AN. {{ $instruction->source_account_name }} senilai Rp. {{ number_format($effectiveParagraphAmount, 0, ',', '.') }} ({{ $paragraphTerbilang }}) dapat digunakan sebagai {{ $instruction->purpose_description }} kepada :
    </p>

    <!-- REKENING TUJUAN -->
    <table class="kv-table">
        <tr>
            <td class="kv-label-wide">Rekening Atas Nama</td>
            <td class="kv-colon">:</td>
            <td>{{ $instruction->dest_account_name }}</td>
        </tr>
        <tr>
            <td class="kv-label-wide">Bank</td>
            <td class="kv-colon">:</td>
            <td>{{ $instruction->dest_bank_name }}</td>
        </tr>
        <tr>
            <td class="kv-label-wide">Nomor Rekening</td>
            <td class="kv-colon">:</td>
            <td>{{ $instruction->dest_account_number }}</td>
        </tr>
    </table>

    <!-- TABEL DAFTAR NAMA KONSUMEN AKAD -->
    <div class="table-heading">DAFTAR NAMA KONSUMEN AKAD</div>
    <table class="consumers-table">
        <thead>
            <tr>
                <th class="col-no">NO</th>
                <th class="col-name" style="text-align: center;">NAMA KONSUMEN</th>
                <th class="col-block">BLOK-NO</th>
                <th class="col-shm">NO. SHM/IMB</th>
                <th class="col-amount" style="text-align: center; padding-right: 6px !important;">DANA YANG DITRANSFER</th>
            </tr>
        </thead>
        <tbody>
            @foreach($instruction->items as $idx => $item)
                <tr>
                    <td class="col-no">{{ $idx + 1 }}</td>
                    <td class="col-name">{{ strtoupper($item->consumer_name) }}</td>
                    <td class="col-block">{{ $item->block_number }}</td>
                    <td class="col-shm">{{ $item->shm_imb_number ?: '-' }}</td>
                    <td class="col-amount">Rp. {{ number_format($item->transfer_amount, 0, ',', '.') }},-</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" style="text-align: center;">JUMLAH</td>
                <td class="col-amount">Rp. {{ number_format($totalAmount, 0, ',', '.') }},-</td>
            </tr>
        </tbody>
    </table>

    <!-- PENUTUP & TANDA TANGAN -->
    <div class="closing-block">
        <p class="closing-text">
            Demikian permohonan ini kami sampaikan, atas perhatian dan kerjasama yang baik kami ucapkan terimakasih
        </p>

        <p class="date-line">
            {{ $instruction->letter_city }}, {{ format_id_full_date($instruction->letter_date) }}
        </p>

        <table class="sig-table">
            <tr>
                <td class="sig-left">
                    <div>Hormat Kami,</div>
                    <div>{{ \App\Models\StandingInstruction::DEFAULT_COMPANY_NAME }}</div>
                </td>
                <td class="sig-right">
                    @if(filled($instruction->approver_1_institution) || filled($instruction->approver_1_name) || filled($instruction->approver_1_title))
                        <div>Mengetahui,</div>
                        <div>{!! nl2br(e($instruction->approver_1_institution)) !!}</div>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="sig-left" style="padding-top: 48px;">
                    <div class="sig-name">{{ strtoupper($instruction->signer_name) }}</div>
                    <div>{{ $instruction->signer_short_title }}</div>
                </td>
                <td class="sig-right" style="padding-top: 48px;">
                    @if(filled($instruction->approver_1_institution) || filled($instruction->approver_1_name) || filled($instruction->approver_1_title))
                        @if(filled($instruction->approver_1_name))
                            <div class="sig-name">{{ strtoupper($instruction->approver_1_name) }}</div>
                        @endif
                        @if(filled($instruction->approver_1_title))
                            <div>{{ $instruction->approver_1_title }}</div>
                        @endif
                    @endif
                </td>
            </tr>
        </table>

        <table class="sig-bottom-table">
            <tr>
                <td class="qr-note-cell">
                    @if(!empty($qrCodeUrl))
                        <strong style="color: #0f172a;">Otentikasi Surat Resmi:</strong><br>
                        Scan QR Code di samping untuk memverifikasi keabsahan surat ini secara langsung di sistem PT. Atlantik Perkasa Abadi.
                    @endif
                </td>
                <td class="sig-center-cell">
                    @if(filled($instruction->approver_2_institution) || filled($instruction->approver_2_name))
                        @if(filled($instruction->approver_2_institution))
                            <div>{!! nl2br(e($instruction->approver_2_institution)) !!}</div>
                        @endif
                        <div class="sig-space-sm"></div>
                        @if(filled($instruction->approver_2_name))
                            <div class="sig-name">{{ strtoupper($instruction->approver_2_name) }}</div>
                        @endif
                        @if(filled($instruction->approver_2_title))
                            <div>{{ $instruction->approver_2_title }}</div>
                        @endif
                    @endif
                </td>
                <td class="qr-box-cell">
                    @if(!empty($qrCodeUrl))
                        <div class="qr-card">
                            <img src="{{ $qrCodeUrl }}" class="qr-img" alt="QR Code Verifikasi Keabsahan Surat">
                            <div class="qr-caption">Scan QR Cek Keabsahan</div>
                            <div class="qr-sub">Surat Terverifikasi Sah</div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
