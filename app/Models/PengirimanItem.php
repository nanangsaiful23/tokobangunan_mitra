<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengirimanItem extends Model
{
    protected $table = 'pengiriman_item';

    protected $guarded = [];

    protected $casts = ['qty' => 'float'];

    public function pengiriman()
    {
        return $this->belongsTo(Pengiriman::class);
    }

    public function penjualanItem()
    {
        return $this->belongsTo(PenjualanItem::class);
    }
}
