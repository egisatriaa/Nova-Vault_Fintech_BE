<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = [];

    public function ledgerEntries()
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
