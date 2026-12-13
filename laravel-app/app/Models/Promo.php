<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $table = 'PROMO';
    protected $primaryKey = 'promo_id';
    
    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'promo_id', 'shop_id', 'promo_name', 'discount_value','start_date','end_date'
    ];
    
}
