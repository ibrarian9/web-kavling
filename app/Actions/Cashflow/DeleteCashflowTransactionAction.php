<?php

namespace App\Actions\Cashflow;

use App\Enums\UnitStatus;
use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\CompanyDebtPayment;
use App\Models\EmployeePayrollPayment;
use App\Models\GeneralReceipt;
use App\Models\InstallmentPayment;
use App\Models\ManualInvoice;
use App\Models\ProjectPayment;
use App\Models\ReceivablePayment;
use App\Models\UnitCommissionPayment;
use App\Models\UnitRefund;
use App\Models\WeeklyMaterialPurchase;
use App\Models\WorkerSalaryPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteCashflowTransactionAction
{
    public function execute(CashflowTransaction $trx): void
    {
        DB::transaction(function () use ($trx) {
            if ($trx->reference_type && $trx->reference_id) {
                $this->cleanupReferencedRecord($trx->reference_type, (int) $trx->reference_id);
            } elseif ($trx->reference_type === EmployeePayrollPayment::class) {
                // Backward compatibility for historical rows where reference_id was null
                $legacyEp = EmployeePayrollPayment::where('cashflow_transaction_id', $trx->id)->first();
                if ($legacyEp) {
                    $legacyEp->delete();
                }
            }

            if ($trx->receipt_photo_path) {
                Storage::disk('public')->delete($trx->receipt_photo_path);
            }

            $trx->delete();
        });
    }

    private function cleanupReferencedRecord(string $referenceType, int $referenceId): void
    {
        if ($referenceType === InstallmentPayment::class) {
            $payment = InstallmentPayment::with('installment')->find($referenceId);
            if ($payment) {
                $installment = $payment->installment;
                if ($payment->receipt_photo_path) {
                    Storage::disk('public')->delete($payment->receipt_photo_path);
                }
                $payment->delete();

                if ($installment && $installment->status !== 'dibatalkan') {
                    $totalPaid = (float) $installment->down_payment + (float) $installment->payments()->sum('amount_paid');
                    $newStatus = $totalPaid >= (float) $installment->total_price ? 'lunas' : 'berjalan';
                    $installment->update(['status' => $newStatus]);
                }
            }
        } elseif ($referenceType === Booking::class) {
            $booking = Booking::with('unit')->find($referenceId);
            if ($booking) {
                if ($booking->unit && UnitStatus::isBooked($booking->unit->status)) {
                    $booking->unit->update(['status' => UnitStatus::TERSEDIA->value]);
                }
                if ($booking->receipt_photo_path) {
                    Storage::disk('public')->delete($booking->receipt_photo_path);
                }
                $booking->delete();
            }
        } elseif ($referenceType === WeeklyMaterialPurchase::class) {
            $purchase = WeeklyMaterialPurchase::find($referenceId);
            if ($purchase) {
                if ($purchase->receipt_photo_path) {
                    Storage::disk('public')->delete($purchase->receipt_photo_path);
                }
                $purchase->delete();
            }
        } elseif ($referenceType === WorkerSalaryPayment::class) {
            $sp = WorkerSalaryPayment::with('payroll')->find($referenceId);
            if ($sp) {
                $payroll = $sp->payroll;
                $oldGross = (float) $sp->amount_gross;
                if ($sp->receipt_photo_path) {
                    Storage::disk('public')->delete($sp->receipt_photo_path);
                }
                $sp->delete();

                if ($payroll) {
                    $newPaid = max(0.0, (float) $payroll->paid_amount - $oldGross);
                    $payroll->update([
                        'paid_amount' => $newPaid,
                        'status' => $newPaid >= (float) $payroll->agreed_salary ? 'lunas' : 'berjalan',
                    ]);
                }
            }
        } elseif ($referenceType === EmployeePayrollPayment::class) {
            $ep = EmployeePayrollPayment::find($referenceId);
            if ($ep) {
                if ($ep->receipt_photo_path) {
                    Storage::disk('public')->delete($ep->receipt_photo_path);
                }
                $ep->delete();
            }
        } elseif ($referenceType === ProjectPayment::class) {
            $pp = ProjectPayment::find($referenceId);
            if ($pp) {
                if ($pp->receipt_photo_path) {
                    Storage::disk('public')->delete($pp->receipt_photo_path);
                }
                $pp->delete();
            }
        } elseif ($referenceType === ManualInvoice::class) {
            $mi = ManualInvoice::find($referenceId);
            if ($mi) {
                $mi->delete();
            }
        } elseif ($referenceType === UnitCommissionPayment::class) {
            $cp = UnitCommissionPayment::with('commission')->find($referenceId);
            if ($cp) {
                $commission = $cp->commission;
                if ($cp->receipt_photo_path) {
                    Storage::disk('public')->delete($cp->receipt_photo_path);
                }
                $cp->delete();

                if ($commission) {
                    $commission->recalculateStatus();
                }
            }
        } elseif ($referenceType === CompanyDebtPayment::class) {
            $dp = CompanyDebtPayment::with('debt')->find($referenceId);
            if ($dp) {
                $debt = $dp->debt;
                if ($dp->receipt_photo_path) {
                    Storage::disk('public')->delete($dp->receipt_photo_path);
                }
                $dp->delete();

                if ($debt) {
                    $newPaid = (float) $debt->payments()->sum('amount');
                    $debt->update([
                        'paid_amount' => $newPaid,
                        'status' => $newPaid >= (float) $debt->amount ? 'lunas' : 'belum_lunas',
                    ]);
                }
            }
        } elseif ($referenceType === ReceivablePayment::class) {
            $rp = ReceivablePayment::with('receivable')->find($referenceId);
            if ($rp) {
                $receivable = $rp->receivable;
                if ($rp->receipt_photo_path) {
                    Storage::disk('public')->delete($rp->receipt_photo_path);
                }
                $rp->delete();

                if ($receivable) {
                    $newPaid = (float) $receivable->payments()->sum('amount');
                    $receivable->update([
                        'paid_amount' => $newPaid,
                        'status' => $newPaid >= (float) $receivable->amount ? 'lunas' : 'belum_lunas',
                    ]);
                }
            }
        } elseif ($referenceType === UnitRefund::class) {
            $refund = UnitRefund::find($referenceId);
            if ($refund) {
                $refund->update(['record_cashflow' => false]);
            }
        } elseif ($referenceType === GeneralReceipt::class) {
            $receipt = GeneralReceipt::find($referenceId);
            if ($receipt) {
                $receipt->update(['record_cashflow' => false]);
            }
        }
    }
}

