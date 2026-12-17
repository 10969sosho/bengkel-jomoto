<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MotorType extends Model
{
    protected $fillable = ['name', 'service_price', 'oil_price'];
}
