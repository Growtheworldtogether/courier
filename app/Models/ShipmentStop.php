<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentStop extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['planned_at' => 'datetime', 'reached_at' => 'datetime'];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
