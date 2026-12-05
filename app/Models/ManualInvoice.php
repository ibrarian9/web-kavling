<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ManualInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'invoice_number',
        'project_id',
        'unit_id',
        'recipient_name',
        'recipient_phone',
        'recipient_address',
        'type',
        'category',
        'amount',
        'invoice_date',
        'due_date',
        'payment_method',
        'status',
        'description',
        'record_cashflow',
        'created_by',
    ];

    protected static function booted()
    {
        static::creating(function ($invoice) {
            if (empty($invoice->uuid)) {
                $invoice->uuid = (string) Str::uuid();
            }
            if (empty($invoice->invoice_number)) {
                $date = $invoice->invoice_date ?? $invoice->created_at ?? now();
                $carbon = \Illuminate\Support\Carbon::parse($date);
                $year = (int) $carbon->format('Y');
                $ym = $carbon->format('Ym');

                $existing = static::query()
                    ->where(function ($q) use ($year) {
                        $q->whereYear('invoice_date', $year)
                            ->orWhereYear('created_at', $year)
                            ->orWhere('invoice_number', 'like', 'INV-MANUAL-' . $year . '%');
                    })
                    ->pluck('invoice_number');

                $maxSeq = 0;
                foreach ($existing as $num) {
                    if (preg_match('/-(\d+)$/', (string) $num, $matches)) {
                        $maxSeq = max($maxSeq, (int) $matches[1]);
                    }
                }

                $seq = max($existing->count(), $maxSeq) + 1;
                $candidate = 'INV-MANUAL-' . $ym . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                while (static::where('invoice_number', $candidate)->exists()) {
                    $seq++;
                    $candidate = 'INV-MANUAL-' . $ym . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                }
                $invoice->invoice_number = $candidate;
            }
        });
    }

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'record_cashflow' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
