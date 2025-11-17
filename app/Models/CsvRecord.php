<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CsvRecord extends Model
{
    protected $fillable = [
        'unique_key',
        'batch_id',
        'data'
    ];

    protected $casts = [
        'data' => 'array'
    ];
}
