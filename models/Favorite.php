<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Favorite extends BaseModel
{
    protected string $table = 'favorites';

    protected array $fillable = [
        'user_id',
        'template_id',
    ];
}
