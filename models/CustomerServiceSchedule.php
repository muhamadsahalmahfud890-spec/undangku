<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class CustomerServiceSchedule extends BaseModel
{
    protected string $table = 'customer_service_schedules';

    protected array $fillable = [
        'day_of_week',
        'day_name_id',
        'day_name_en',
        'is_open',
        'open_time',
        'close_time',
        'timezone',
        'notes',
    ];
}
