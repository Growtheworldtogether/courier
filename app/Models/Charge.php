<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Charge extends Model
{
    /** Each charge must be one of these: no free-form "pay me" lines. */
    public const TYPES = [
        'duties_taxes' => 'Import duties and taxes',
        'storage' => 'Storage fee',
        'address_correction' => 'Address correction',
        'extra_handling' => 'Extra handling',
        'reweigh' => 'Weight adjustment',
        'shipping' => 'Shipping charge',
    ];

    protected $guarded = ['id', 'number', 'status', 'paid_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Charge $c) {
            $c->number ??= 'INV-'.now()->format('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        });
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function typeName(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
