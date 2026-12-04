<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Review extends BaseModel
{
    protected string $table = 'reviews';
    protected bool $softDelete = true;

    protected array $fillable = [
        'user_id',
        'template_id',
        'order_id',
        'rating',
        'comment',
        'is_published',
        'moderated_by_admin_id',
    ];
}
