<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
        protected $fillable = [
            'user_id',
            'blockchain',
            'address',
            'mnemonic',
            'xpub',
            'address_index',
        ];

        protected $hidden = [
            'mnemonic',
            'xpub',
        ];
}
