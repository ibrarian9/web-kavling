<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferLetterItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'offer_letter_id',
        'unit_id',
        'sort_order',
        'description',
        'specification',
        'price',
        'unit_label',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'price' => 'decimal:2',
    ];

    public function offerLetter(): BelongsTo
    {
        return $this->belongsTo(OfferLetter::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}

