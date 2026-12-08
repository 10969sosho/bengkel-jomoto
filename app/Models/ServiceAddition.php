<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceAddition extends Model
{
    public const OPEN_STATUSES = ['pending', 'approved'];

    protected $fillable = ['description', 'status'];

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu konfirmasi SA',
            'approved' => 'Diteruskan ke teknisi',
            'completed' => 'Dikerjakan, menunggu pemeriksaan SA',
            'finalized' => 'Masuk estimasi akhir',
            'rejected' => 'Ditolak SA',
        };
    }
}
