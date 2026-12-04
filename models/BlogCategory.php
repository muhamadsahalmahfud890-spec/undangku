<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class BlogCategory extends BaseModel
{
    protected string $table = 'blog_categories';
    protected bool $softDelete = true;

    protected array $fillable = [
        'name_id',
        'name_en',
        'slug',
        'description_id',
        'description_en',
        'is_active',
    ];
}
