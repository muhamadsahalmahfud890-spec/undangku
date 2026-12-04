<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class TemplatePreview extends BaseModel
{
    protected string $table = 'template_previews';

    protected array $fillable = [
        'template_id',
        'image_path',
        'caption',
        'sort_order',
    ];
}
