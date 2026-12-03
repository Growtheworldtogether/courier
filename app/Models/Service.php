<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Shipping services; names, delivery notes and label wording are editable in admin. */
class Service extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'min_weight_lb' => 'decimal:2'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true)->orderBy('sort');
    }

    public function isDomestic(): bool
    {
        return $this->region === 'domestic';
    }
}
