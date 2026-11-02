<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = [
        'type',
        'label',
        'asset',
        'chain',
        'address',
        'qr_image',
        'bank_name',
        'account_number',
        'account_holder',
        'notes',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected function qrImageUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (! $this->qr_image) {
                    return null;
                }

                // Use /files/ instead of /storage/ because server blocks /storage/ path
                return asset('files/'.ltrim($this->qr_image, '/'));
            },
        );
    }
}
