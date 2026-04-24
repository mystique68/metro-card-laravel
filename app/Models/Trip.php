<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Trip extends Model
{
    protected $fillable = [
        'card_id_ref',
        'check_in_station',
        'check_in_time',
        'check_out_station',
        'check_out_time',
        'fare',
    ];

    protected $casts = [
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
    ];

    /**
     * Get the card that owns this trip.
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class, 'card_id_ref');
    }
}
