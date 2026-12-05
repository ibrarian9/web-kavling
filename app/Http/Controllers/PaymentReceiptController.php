<?php

namespace App\Http\Controllers;

use App\Models\CashflowTransaction;
use App\Models\CompanyDebtPayment;
use App\Models\CompanyReceivable;
use App\Models\ExternalProjectMaterial;
use App\Models\ExternalProjectWorkerWage;
use App\Models\ReceivablePayment;
use App\Models\UnitCommissionPayment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\TerbilangHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PaymentReceiptController extends Controller
{
    public const VALID_TYPES = [
        'commission-payment',
        'company-debt-payment',
        'company-receivable',
        'receivable-payment',
        'external-wage',
        'external-material',
        'cashflow',
    ];

    public function streamCommissionPayment(int $id)
    {
        return $this->streamByType('commission-payment', $id);
    }

    public function streamCompanyDebtPayment(int $id)
    {
        return $this->streamByType('company-debt-payment', $id);
    }

    public function streamCompanyReceivable(int $id)
    {
        return $this->streamByType('company-receivable', $id);
    }

    public function streamReceivablePayment(int $id)
    {
        return $this->streamByType('receivable-payment', $id);
    }

    public function streamExternalWage(int $id)
    {
        return $this->streamByType('external-wage', $id);
    }

    public function streamExternalMaterial(int $id)
    {
        return $this->streamByType('external-material', $id);
    }

    public function streamCashflow(int $id)
    {
        return $this->streamByType('cashflow', $id);
    }

    protected function streamByType(string $type, int $id)
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (!$user) {
            abort(403, 'Silakan login untuk mengakses dokumen resi pembayaran.');
        }

        $data = $this->resolveReceiptData($type, $id, $user);

        $verifyUrl = $this->buildSignedVerifyUrl($type, $id);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);
        $receiptPhotoBase64 = $this->encodeReceiptPhoto($data['photo_path'] ?? null);

        $viewData = array_merge($data, [
            'terbilang' => TerbilangHelper::rupiah((float) $data['amount']),
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'receiptPhotoBase64' => $receiptPhotoBase64,
        ]);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'Helvetica',
        ])->setPaper('a4', 'portrait')->loadView('receipts.unified_pdf', $viewData);

        $cleanRef = preg_replace('/[^A-Za-z0-9_-]/', '-', $data['receipt_number']);
        $fileName = $cleanRef . '.pdf';

        ActivityLogger::log(
            'PDF_EXPORT_PAYMENT_RECEIPT',
            "Pengguna {$user->name} mencetak / mengunduh {$data['doc_title']} ({$data['receipt_number']}) sebesar Rp " . number_format((float) $data['amount'], 0, ',', '.') . '.'
        );

        return $pdf->stream($fileName);
    }

    /**
     * Halaman verifikasi publik (tanpa login) ketika QR Code pada resi PDF dipindai.
     */
    public function verify(Request $request, string $type, int $id)
    {
        if (!in_array($type, self::VALID_TYPES, true)) {
            abort(404);
        }

        $expectedToken = self::verificationToken($type, $id);
        $providedToken = (string) $request->query('t', '');
        if ($providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            abort(404, 'Kode verifikasi resi tidak valid.');
        }

        $data = $this->resolveReceiptData($type, $id, null);

        return view('receipts.verify_public', array_merge($data, [
            'terbilang' => TerbilangHelper::rupiah((float) $data['amount']),
        ]));
    }

    public static function verificationToken(string $type, int $id): string
    {
        return substr(hash_hmac('sha256', "{$type}:{$id}", (string) config('app.key')), 0, 16);
    }

    protected function buildSignedVerifyUrl(string $type, int $id): string
    {
        return route('verify.payment-receipt', [
            'type' => $type,
            'id' => $id,
            't' => self::verificationToken($type, $id),
        ]);
    }

    /**
     * Load model, enforce role authorization (when $user is given), and build unified presentation data.
     */
    protected function resolveReceiptData(string $type, int $id, ?User $user): array
    {
        return match ($type) {
            'commission-payment' => $this->buildCommissionPaymentData($id, $user),
            'company-debt-payment' => $this->buildCompanyDebtPaymentData($id, $user),
            'company-receivable' => $this->buildCompanyReceivableData($id, $user),
            'receivable-payment' => $this->buildReceivablePaymentData($id, $user),
            'external-wage' => $this->buildExternalWageData($id, $user),
            'external-material' => $this->buildExternalMaterialData($id, $user),
            'cashflow' => $this->buildCashflowData($id, $user),
            default => abort(404),
        };
    }

    protected function buildCommissionPaymentData(int $id, ?User $user): array
    {
        $payment = UnitCommissionPayment::with(['commission.project', 'commission.unit', 'creator'])->findOrFail($id);
        $commission = $payment->commission;

        if ($user) {
            $canAccess = $user->isFounder() || $user->isFinance() || $user->isSupervisor()
                || ($user->isMarketing() && $commission && (int) $commission->marketing_id === (int) $user->id);
            if (!$canAccess) {
                abort(403, 'Anda tidak memiliki hak akses untuk mencetak resi pembayaran komisi ini.');
            }
        }

        $totalCommission = (float) ($commission?->commission_amount ?? $payment->amount);
        $totalPaid = (float) ($commission?->paid_amount ?? $payment->amount);
        $remaining = max(0.0, $totalCommission - $totalPaid);
        $pct = $commission && (float) $commission->percentage > 0 ? ' (' . (float) $commission->percentage . '%)' : '';

        return [
            'receipt_type' => 'commission-payment',
            'accent_color' => '#6d28d9',
            'accent_bg' => '#f5f3ff',
            'accent_border' => '#ddd6fe',
            'doc_title' => 'RESI PEMBAYARAN KOMISI',
            'doc_subtitle' => 'Bukti Pembayaran Komisi / Fee Penjualan Unit Properti',
            'receipt_number' => 'RESI-KMS-' . str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT),
            'transaction_date' => $payment->payment_date,
            'party_label' => 'Penerima Komisi (Agen / Marketing)',
            'party_name' => $commission?->seller_name ?? 'Agen / Marketing',
            'party_sub' => $commission?->seller_phone ? 'Telp/WA: ' . $commission->seller_phone : null,
            'context_label' => 'Proyek & Unit Penjualan',
            'context_title' => $commission?->project?->name ?? 'Non-Proyek',
            'context_sub' => $commission?->unit ? 'Unit ' . $commission->unit->code : 'Umum',
            'payment_method' => $payment->payment_method ?: 'Transfer Bank',
            'creator_name' => $payment->creator?->name ?? 'Tim Finance / Manajemen',
            'amount' => (float) $payment->amount,
            'amount_label' => 'TOTAL KOMISI DIBAYARKAN',
            'rows' => [
                [
                    'title' => 'Pembayaran Komisi Penjualan Unit' . $pct,
                    'sub' => 'Metode Pembayaran: ' . ($payment->payment_method ?: 'Transfer Bank'),
                    'amount' => (float) $payment->amount,
                ],
            ],
            'summary_line' => sprintf(
                'Total Kesepakatan Komisi: Rp %s | Akumulasi Terbayar: Rp %s | Sisa Terutang: Rp %s (%s)',
                number_format($totalCommission, 0, ',', '.'),
                number_format($totalPaid, 0, ',', '.'),
                number_format($remaining, 0, ',', '.'),
                $remaining <= 0 ? 'LUNAS' : 'CICILAN BERJALAN'
            ),
            'notes' => $payment->notes ?: $commission?->notes,
            'status_badge' => $remaining <= 0 ? 'KOMISI LUNAS' : 'PEMBAYARAN TAHAP / CICILAN',
            'photo_path' => $payment->receipt_photo_path,
        ];
    }

    protected function buildCompanyDebtPaymentData(int $id, ?User $user): array
    {
        if ($user && !$user->isFounder() && !$user->isFinance() && !$user->isSupervisor()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak resi pembayaran utang perusahaan.');
        }

        $payment = CompanyDebtPayment::with(['debt.project', 'creator'])->findOrFail($id);
        $debt = $payment->debt;

        $totalDebt = (float) ($debt?->amount ?? $payment->amount);
        $totalPaid = (float) ($debt?->paid_amount ?? $payment->amount);
        $remaining = max(0.0, $totalDebt - $totalPaid);

        return [
            'receipt_type' => 'company-debt-payment',
            'accent_color' => '#be123c',
            'accent_bg' => '#fff1f2',
            'accent_border' => '#fecdd3',
            'doc_title' => 'RESI PEMBAYARAN UTANG',
            'doc_subtitle' => 'Bukti Pembayaran Kewajiban Sub-kon, Vendor & Operasional',
            'receipt_number' => 'RESI-UTG-' . str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT),
            'transaction_date' => $payment->payment_date,
            'party_label' => 'Dibayarkan Kepada (' . ($debt?->creditor_type_label ?? 'Kreditur') . ')',
            'party_name' => $debt?->creditor_name ?? 'Kreditur / Vendor',
            'party_sub' => $debt?->creditor_phone ? 'Telp/WA: ' . $debt->creditor_phone : null,
            'context_label' => 'Keperluan & Proyek Terkait',
            'context_title' => $debt?->title ?? 'Pembayaran Utang Perusahaan',
            'context_sub' => $debt?->project ? 'Proyek: ' . $debt->project->name : 'Di Luar Proyek / Kantor Pusat',
            'payment_method' => $payment->payment_method ?: 'Transfer Bank',
            'creator_name' => $payment->creator?->name ?? 'Tim Finance / Manajemen',
            'amount' => (float) $payment->amount,
            'amount_label' => 'TOTAL PEMBAYARAN UTANG',
            'rows' => [
                [
                    'title' => 'Pembayaran Utang: ' . ($debt?->title ?? '-'),
                    'sub' => 'Kategori: ' . ($debt?->creditor_type_label ?? 'Utang') . ' | Metode: ' . ($payment->payment_method ?: 'Transfer Bank'),
                    'amount' => (float) $payment->amount,
                ],
            ],
            'summary_line' => sprintf(
                'Total Utang: Rp %s | Akumulasi Terbayar: Rp %s | Sisa Utang: Rp %s (%s)',
                number_format($totalDebt, 0, ',', '.'),
                number_format($totalPaid, 0, ',', '.'),
                number_format($remaining, 0, ',', '.'),
                $remaining <= 0 ? 'LUNAS' : 'BELUM LUNAS'
            ),
            'notes' => $payment->notes ?: $debt?->notes,
            'status_badge' => $remaining <= 0 ? 'UTANG LUNAS' : 'CICILAN TERBAYAR',
            'photo_path' => $payment->receipt_photo_path,
        ];
    }

    protected function buildCompanyReceivableData(int $id, ?User $user): array
    {
        if ($user && !$user->isFounder() && !$user->isFinance() && !$user->isSupervisor()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak tanda terima kasbon/pinjaman.');
        }

        $receivable = CompanyReceivable::with(['worker', 'user', 'creator'])->findOrFail($id);
        $totalLoan = (float) $receivable->amount;
        $totalReturned = (float) $receivable->paid_amount;
        $remaining = max(0.0, $totalLoan - $totalReturned);

        return [
            'receipt_type' => 'company-receivable',
            'accent_color' => '#0369a1',
            'accent_bg' => '#f0f9ff',
            'accent_border' => '#bae6fd',
            'doc_title' => 'BUKTI PENCAIRAN KASBON',
            'doc_subtitle' => 'Tanda Terima Pinjaman / Piutang Staf, Mandor & Pekerja',
            'receipt_number' => 'RESI-KSB-' . str_pad((string) $receivable->id, 5, '0', STR_PAD_LEFT),
            'transaction_date' => $receivable->loan_date,
            'party_label' => 'Penerima Pinjaman / Kasbon',
            'party_name' => $receivable->debtor_name,
            'party_sub' => 'Kategori: ' . ucfirst((string) ($receivable->debtor_type ?: 'Peminjam')),
            'context_label' => 'Status Pinjaman',
            'context_title' => 'Pencairan Kasbon / Piutang Perusahaan',
            'context_sub' => $remaining <= 0 ? 'Status Saat Ini: Lunas' : 'Sisa Kewajiban: Rp ' . number_format($remaining, 0, ',', '.'),
            'payment_method' => 'Kas Perusahaan',
            'creator_name' => $receivable->creator?->name ?? 'Tim Finance / Manajemen',
            'amount' => $totalLoan,
            'amount_label' => 'NOMINAL PINJAMAN / KASBON DICAIRKAN',
            'rows' => [
                [
                    'title' => 'Pencairan Pinjaman / Kasbon a.n. ' . $receivable->debtor_name,
                    'sub' => 'Dicatat sebagai piutang perusahaan pada tanggal ' . format_id_date($receivable->loan_date),
                    'amount' => $totalLoan,
                ],
            ],
            'summary_line' => sprintf(
                'Total Pinjaman: Rp %s | Sudah Dikembalikan: Rp %s | Sisa Piutang: Rp %s (%s)',
                number_format($totalLoan, 0, ',', '.'),
                number_format($totalReturned, 0, ',', '.'),
                number_format($remaining, 0, ',', '.'),
                $remaining <= 0 ? 'LUNAS' : 'BELUM LUNAS'
            ),
            'notes' => $receivable->notes,
            'status_badge' => $remaining <= 0 ? 'PIUTANG LUNAS' : 'KASBON AKTIF',
            'photo_path' => null,
        ];
    }

    protected function buildReceivablePaymentData(int $id, ?User $user): array
    {
        if ($user && !$user->isFounder() && !$user->isFinance() && !$user->isSupervisor()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak resi pengembalian piutang.');
        }

        $payment = ReceivablePayment::with(['receivable', 'creator'])->findOrFail($id);
        $receivable = $payment->receivable;

        $totalLoan = (float) ($receivable?->amount ?? $payment->amount);
        $totalReturned = (float) ($receivable?->paid_amount ?? $payment->amount);
        $remaining = max(0.0, $totalLoan - $totalReturned);

        return [
            'receipt_type' => 'receivable-payment',
            'accent_color' => '#047857',
            'accent_bg' => '#ecfdf5',
            'accent_border' => '#a7f3d0',
            'doc_title' => 'KWITANSI PENGEMBALIAN KASBON',
            'doc_subtitle' => 'Bukti Penerimaan Pembayaran Piutang / Pengembalian Kasbon',
            'receipt_number' => 'RESI-PTG-' . str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT),
            'transaction_date' => $payment->payment_date,
            'party_label' => 'Telah Diterima Dari (Peminjam)',
            'party_name' => $receivable?->debtor_name ?? 'Peminjam',
            'party_sub' => $receivable?->loan_date ? 'Tanggal Pinjaman Awal: ' . format_id_date($receivable->loan_date) : null,
            'context_label' => 'Tujuan Penerimaan',
            'context_title' => 'Pengembalian Piutang / Kasbon Perusahaan',
            'context_sub' => 'Metode Setoran: ' . ($payment->payment_method ?: 'Cash / Tunai'),
            'payment_method' => $payment->payment_method ?: 'Cash / Tunai',
            'creator_name' => $payment->creator?->name ?? 'Tim Finance / Manajemen',
            'amount' => (float) $payment->amount,
            'amount_label' => 'TOTAL PENGEMBALIAN DITERIMA',
            'rows' => [
                [
                    'title' => 'Setoran Pengembalian Kasbon / Piutang',
                    'sub' => 'Diterima melalui ' . ($payment->payment_method ?: 'Cash / Tunai'),
                    'amount' => (float) $payment->amount,
                ],
            ],
            'summary_line' => sprintf(
                'Total Pinjaman Awal: Rp %s | Total Dikembalikan: Rp %s | Sisa Piutang: Rp %s (%s)',
                number_format($totalLoan, 0, ',', '.'),
                number_format($totalReturned, 0, ',', '.'),
                number_format($remaining, 0, ',', '.'),
                $remaining <= 0 ? 'LUNAS' : 'BELUM LUNAS'
            ),
            'notes' => $payment->notes ?: $receivable?->notes,
            'status_badge' => $remaining <= 0 ? 'KASBON LUNAS' : 'PENGEMBALIAN DITERIMA',
            'photo_path' => $payment->receipt_photo_path,
        ];
    }

    protected function buildExternalWageData(int $id, ?User $user): array
    {
        if ($user && !$user->isFounder()) {
            abort(403, 'Akses khusus Founder untuk resi upah tukang Proyek Luar.');
        }

        $wage = ExternalProjectWorkerWage::with(['externalProject', 'creator'])->findOrFail($id);
        $project = $wage->externalProject;

        return [
            'receipt_type' => 'external-wage',
            'accent_color' => '#0f766e',
            'accent_bg' => '#f0fdfa',
            'accent_border' => '#99f6e4',
            'doc_title' => 'RESI UPAH TUKANG PROYEK LUAR',
            'doc_subtitle' => 'Bukti Pembayaran Upah Pekerja & Mandor Proyek Luar',
            'receipt_number' => 'RESI-UPL-' . str_pad((string) $wage->id, 5, '0', STR_PAD_LEFT),
            'transaction_date' => $wage->payment_date,
            'party_label' => 'Penerima Upah (Pekerja)',
            'party_name' => $wage->worker_name,
            'party_sub' => 'Peran: ' . ucfirst((string) $wage->role_type) . ' | Skema: ' . ucfirst((string) $wage->wage_type),
            'context_label' => 'Proyek Luar',
            'context_title' => $project?->name ?? 'Proyek Luar',
            'context_sub' => $project?->location ?: ($project?->client_name ? 'Klien: ' . $project->client_name : 'Non-Kavling'),
            'payment_method' => 'Kas Proyek Luar',
            'creator_name' => $wage->creator?->name ?? 'Founder / Manajemen',
            'amount' => (float) $wage->amount,
            'amount_label' => 'TOTAL UPAH DIBAYARKAN',
            'rows' => [
                [
                    'title' => 'Pembayaran Upah ' . ucfirst((string) $wage->role_type) . ' (' . ucfirst((string) $wage->wage_type) . ')',
                    'sub' => 'Proyek Luar: ' . ($project?->name ?? '-'),
                    'amount' => (float) $wage->amount,
                ],
            ],
            'summary_line' => null,
            'notes' => $wage->notes,
            'status_badge' => 'UPAH TERBAYAR',
            'photo_path' => $wage->receipt_photo,
        ];
    }

    protected function buildExternalMaterialData(int $id, ?User $user): array
    {
        if ($user && !$user->isFounder()) {
            abort(403, 'Akses khusus Founder untuk nota material Proyek Luar.');
        }

        $material = ExternalProjectMaterial::with(['externalProject', 'creator'])->findOrFail($id);
        $project = $material->externalProject;

        return [
            'receipt_type' => 'external-material',
            'accent_color' => '#b45309',
            'accent_bg' => '#fffbeb',
            'accent_border' => '#fde68a',
            'doc_title' => 'NOTA BELANJA PROYEK LUAR',
            'doc_subtitle' => 'Bukti Pembelian Material & Logistik Proyek Luar',
            'receipt_number' => 'RESI-MPL-' . str_pad((string) $material->id, 5, '0', STR_PAD_LEFT),
            'transaction_date' => $material->purchase_date,
            'party_label' => 'Toko / Supplier',
            'party_name' => $material->supplier ?: 'Supplier / Toko Umum',
            'party_sub' => null,
            'context_label' => 'Proyek Luar',
            'context_title' => $project?->name ?? 'Proyek Luar',
            'context_sub' => $project?->location ?: ($project?->client_name ? 'Klien: ' . $project->client_name : 'Non-Kavling'),
            'payment_method' => 'Kas Proyek Luar',
            'creator_name' => $material->creator?->name ?? 'Founder / Manajemen',
            'amount' => (float) $material->total_price,
            'amount_label' => 'TOTAL BELANJA MATERIAL',
            'rows' => [
                [
                    'title' => $material->item_name,
                    'sub' => sprintf(
                        'Qty: %s %s x Rp %s',
                        rtrim(rtrim(number_format((float) $material->quantity, 2, ',', '.'), '0'), ','),
                        $material->unit ?: 'pcs',
                        number_format((float) $material->unit_price, 0, ',', '.')
                    ),
                    'amount' => (float) $material->total_price,
                ],
            ],
            'summary_line' => null,
            'notes' => $material->notes,
            'status_badge' => 'BELANJA TERCATAT',
            'photo_path' => $material->receipt_photo,
        ];
    }

    protected function buildCashflowData(int $id, ?User $user): array
    {
        if ($user && !$user->isFounder() && !$user->isFinance()) {
            abort(403, 'Akses ditolak. Bukti transaksi Arus Kas hanya dapat diakses oleh Founder dan Finance.');
        }

        $trx = CashflowTransaction::with(['project', 'creator'])->findOrFail($id);
        $isIn = $trx->type === 'masuk';
        $prefix = $isIn ? 'BKM' : 'BKK';
        $categoryLabel = ucwords(str_replace('_', ' ', (string) $trx->category));

        return [
            'receipt_type' => 'cashflow',
            'accent_color' => $isIn ? '#047857' : '#be123c',
            'accent_bg' => $isIn ? '#ecfdf5' : '#fff1f2',
            'accent_border' => $isIn ? '#a7f3d0' : '#fecdd3',
            'doc_title' => $isIn ? 'BUKTI KAS MASUK (BKM)' : 'BUKTI KAS KELUAR (BKK)',
            'doc_subtitle' => 'Voucher Resmi Pencatatan Mutasi Arus Kas Perusahaan',
            'receipt_number' => $prefix . '-' . str_pad((string) $trx->id, 6, '0', STR_PAD_LEFT),
            'transaction_date' => $trx->transaction_date,
            'party_label' => 'Kategori & Jenis Mutasi',
            'party_name' => $categoryLabel,
            'party_sub' => $isIn ? 'Tipe Mutasi: Kas Masuk (Pemasukan)' : 'Tipe Mutasi: Kas Keluar (Pengeluaran)',
            'context_label' => 'Unit / Proyek Terkait',
            'context_title' => $trx->project?->name ?? 'Non-Proyek / Kantor Pusat',
            'context_sub' => $trx->reference_type ? 'Referensi: ' . class_basename($trx->reference_type) . ' #' . $trx->reference_id : 'Entri Mutasi Kas Manual',
            'payment_method' => 'Kas / Bank Perusahaan',
            'creator_name' => $trx->creator?->name ?? 'Sistem / Tim Finance',
            'amount' => (float) $trx->amount,
            'amount_label' => $isIn ? 'TOTAL KAS MASUK' : 'TOTAL KAS KELUAR',
            'rows' => [
                [
                    'title' => $trx->description,
                    'sub' => 'Kategori: ' . $categoryLabel . ' | Mutasi #TRX-' . $trx->id,
                    'amount' => (float) $trx->amount,
                ],
            ],
            'summary_line' => null,
            'notes' => null,
            'status_badge' => $isIn ? 'TERCATAT DI KAS MASUK' : 'TERCATAT DI KAS KELUAR',
            'photo_path' => $trx->receipt_photo_path,
        ];
    }

    private function generateQrBase64(string $url): string
    {
        $svg = QrCode::format('svg')->size(150)->margin(1)->generate($url);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private function encodeReceiptPhoto(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $fullPath = storage_path('app/public/' . ltrim($path, '/'));
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            return null;
        }

        $mime = $ext === 'jpg' ? 'jpeg' : $ext;
        $data = @file_get_contents($fullPath);
        if ($data === false) {
            return null;
        }

        return 'data:image/' . $mime . ';base64,' . base64_encode($data);
    }
}

