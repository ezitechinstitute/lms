<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $table = 'currencies';
    public $timestamps = false;
    protected $dateFormat = 'U';
    protected $guarded = ['id'];
    protected $casts = [
        'exchange_rate' => 'decimal:8',
    ];

    static $currencyPositions = ['left', 'right', 'left_with_space', 'right_with_space'];
}
