<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RadiusLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['logged_at' => 'datetime'];
    }
}
