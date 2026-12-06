<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class HowToOrderStep extends BaseModel
{
    protected string $table = 'how_to_order_steps';

    protected array $fillable = [
        'step_number',
        'title_id',
        'title_en',
        'description_id',
        'description_en',
        'image_path',
        'sort_order',
        'is_active',
    ];
}
