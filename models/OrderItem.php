<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class OrderItem extends BaseModel
{
    protected string $table = 'order_items';

    protected array $fillable = [
        'order_id',
        'item_type',
        'package_id',
        'template_id',
        'item_name_snapshot',
        'template_name_snapshot',
        'unit_price_snapshot',
        'quantity',
        'total_price_snapshot',
        'duration_days_snapshot',
        'features_snapshot_json',
    ];
}
