<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Holiday extends BaseModel
{
    protected string $table = 'holidays';

    protected array $fillable = [
        'holiday_date',
        'name_id',
        'name_en',
        'is_cs_closed',
        'notes',
    ];
}
