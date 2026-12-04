<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class TemplateTag extends BaseModel
{
    protected string $table = 'template_tags';

    protected array $fillable = [
        'name_id',
        'name_en',
        'slug',
    ];

    /** @return array<int, array<string, mixed>> */
    public function findByTemplateId(int $templateId): array
    {
        return Database::query(
            'SELECT tt.*
             FROM template_tags tt
             INNER JOIN template_tag_map m ON m.tag_id = tt.id
             WHERE m.template_id = :template_id
             ORDER BY tt.name_id ASC',
            ['template_id' => $templateId]
        )->fetchAll();
    }
}
