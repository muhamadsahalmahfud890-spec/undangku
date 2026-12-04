<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class PaymentChannel extends BaseModel
{
    protected string $table = 'payment_channels';
    protected bool $softDelete = true;

    protected array $fillable = [
        'channel_type',
        'name',
        'account_number',
        'account_holder_name',
        'qris_image_path',
        'instructions',
        'is_active',
        'sort_order',
    ];
}
