<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class TemplateCategory extends BaseModel
{
    protected string $table = 'template_categories';
    protected bool $softDelete = true;

    protected array $fillable = [
        'name_id',
        'name_en',
        'slug',
        'description_id',
        'description_en',
        'sort_order',
        'is_active',
    ];
}
