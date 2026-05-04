<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TargetGift extends Model
{
    protected $fillable = ['target_amount', 'gift_name', 'status'];

    protected $casts = [
        'target_amount' => 'float',
    ];
}