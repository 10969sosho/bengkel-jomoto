<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PromoVoucher extends Model
{
    public const ITEM_CATEGORY = 'Voucher Promo';

    protected $fillable = ['code', 'oil_name', 'expires_on'];

    protected function casts(): array
    {
        return ['expires_on' => 'date'];
    }

    public function serviceOrder(): HasOne
    {
        return $this->hasOne(ServiceOrder::class);
    }

    /** @return list<array{item_type: string, item_name: string}> */
    public function benefits(): array
    {
        return [
            ['item_type' => 'service', 'item_name' => 'Pengecekan kendaraan'],
            ['item_type' => 'sparepart', 'item_name' => $this->oil_name],
        ];
    }
}
