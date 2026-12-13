<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopologyLayout extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'nodes' => 'array',
            'edges' => 'array',
        ];
    }
}