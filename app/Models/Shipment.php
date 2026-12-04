<?php

namespace App\Models;

use App\Support\TrackingNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    public const STATUSES = [
        'requested' => 'Request received',
        'booked' => 'Label created',
        'picked_up' => 'Picked up',
        'in_transit' => 'In transit',
        'customs' => 'In customs',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'on_hold' => 'On hold',
        'exception' => 'Delivery exception',
        'cancelled' => 'Cancelled',
    ];

    public function isRequest(): bool
    {
        return $this->status === 'requested';
    }

    protected $guarded = ['id', 'tracking_number'];

    protected $attributes = [
        'status' => 'booked',
        'auto_advance' => true,
        'pieces' => 1,
        'billing' => 'P/P',
        'shipping_charge' => 0,
    ];

    protected function casts(): array
    {
        return [
            'ship_date' => 'date',
            'estimated_delivery' => 'datetime',
            'held_at' => 'datetime',
            'delivered_at' => 'datetime',
            'shipped_at' => 'datetime',
            'auto_advance' => 'boolean',
            'weight_lb' => 'decimal:2',
            'declared_value' => 'decimal:2',
            'shipping_charge' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Shipment $s) {
            $s->tracking_number ??= TrackingNumber::make();
        });
    }

    public function stops(): HasMany
    {
        return $this->hasMany(ShipmentStop::class)->orderBy('position');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class)->orderBy('id');
    }

    public function serviceRow(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service', 'code');
    }

    public function serviceName(): string
    {
        return $this->serviceRow?->name ?? $this->service;
    }

    public function statusName(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    /** False while the shipment only shows "Label Created", before you press Start shipping. */
    public function isShipping(): bool
    {
        return $this->shipped_at !== null;
    }

    public function isHeld(): bool
    {
        return $this->held_at !== null;
    }

    public function isInternational(): bool
    {
        return $this->sender_country !== $this->receiver_country;
    }

    public function prettyNumber(): string
    {
        return TrackingNumber::pretty($this->tracking_number);
    }

    public function senderPlace(): string
    {
        return static::place($this->sender_city, $this->sender_state, $this->sender_country);
    }

    public function receiverPlace(): string
    {
        return static::place($this->receiver_city, $this->receiver_state, $this->receiver_country);
    }

    /** The recipient's local time zone, e.g. America/Chicago. */
    public function recipientTimezone(): string
    {
        return \App\Support\Timezones::for($this->receiver_country, $this->receiver_state, $this->receiver_city);
    }

    /** A stored (UTC) moment shown on the recipient's clock. */
    public function localTime(?\Carbon\CarbonInterface $at): ?\Carbon\Carbon
    {
        return $at ? \Carbon\Carbon::instance($at)->timezone($this->recipientTimezone()) : null;
    }

    /** "Atlanta, GA, US" or "London, GB" */
    public static function place(?string $city, ?string $state, ?string $country): string
    {
        return implode(', ', array_filter([trim((string) $city), trim((string) $state), $country], fn ($v) => $v !== '' && $v !== null));
    }

    /** Routing line for the label: "GA 303 9-01" for US, "GB LON 2-14" abroad. */
    public function routingCode(): string
    {
        $country = $this->receiver_country;
        $post = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->receiver_postcode));

        if ($country === 'US' && strlen($post) >= 3) {
            $area = strtoupper(substr((string) $this->receiver_state, 0, 2)).' '.substr($post, 0, 3);
        } else {
            $area = $country.' '.strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $this->receiver_city), 0, 3));
        }

        $sort = (crc32($this->tracking_number) % 9 + 1).'-'.str_pad((string) (crc32($post.$this->id) % 60), 2, '0', STR_PAD_LEFT);

        return $area.' '.$sort;
    }

    public function unpaidCharges()
    {
        return $this->charges->where('status', 'unpaid');
    }

    public function getRouteKeyName(): string
    {
        return 'tracking_number';
    }
}
