<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class DigitalEnvelope extends BaseModel
{
    protected string $table = 'digital_envelopes';

    protected array $fillable = [
        'invitation_id',
        'channel_type',
        'provider_name',
        'account_number',
        'account_holder_name',
        'qris_image_url',
        'is_active',
        'sort_order',
    ];
}
