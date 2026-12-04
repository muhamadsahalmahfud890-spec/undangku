<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class ContactInformation extends BaseModel
{
    protected string $table = 'contact_information';

    protected array $fillable = [
        'contact_type',
        'label_id',
        'label_en',
        'value',
        'link_url',
        'sort_order',
        'is_active',
    ];
}
