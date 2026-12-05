<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StandingInstructionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'standing_instruction_id',
        'unit_id',
        'sort_order',
        'consumer_name',
        'block_number',
        'shm_imb_number',
        'transfer_amount',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'transfer_amount' => 'decimal:2',
    ];

    public function standingInstruction(): BelongsTo
    {
        return $this->belongsTo(StandingInstruction::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}

