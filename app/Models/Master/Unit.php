<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
#[Fillable([
    'nama_unit',
    'is_active',
])]

class Unit extends Model
{
    
}
