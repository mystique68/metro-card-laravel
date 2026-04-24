<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Card extends Model
{
    protected $fillable = ['card_id', 'balance'];

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'card_id_ref');
    }
}
