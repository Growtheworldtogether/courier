<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Payment methods come from a fixed list of business payment types, each with
 * structured fields. Funds always go to the company named in branding.
 */
class PaymentMethod extends Model
{
    public const TYPES = [
        'bank_transfer' => [
            'name' => 'ACH / wire transfer',
            'fields' => [
                'bank_name' => 'Bank name',
                'routing_number' => 'ABA routing number',
                'account_number' => 'Account number',
                'swift' => 'SWIFT code (international wires)',
            ],
        ],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'config' => 'encrypted:array'];
    }

    public function typeName(): string
    {
        return self::TYPES[$this->type]['name'] ?? $this->type;
    }

    public function fields(): array
    {
        return self::TYPES[$this->type]['fields'] ?? [];
    }
}
