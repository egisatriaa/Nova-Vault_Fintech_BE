<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerEntry extends Model
{
    protected $guarded = [];

    const UPDATED_AT = null;

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
