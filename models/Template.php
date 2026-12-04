<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class Template extends BaseModel
{
    protected string $table = 'templates';
    protected bool $softDelete = true;

    protected array $fillable = [
        'category_id',
        'code',
        'name_id',
        'name_en',
        'slug',
        'description_id',
        'description_en',
        'preview_url',
        'thumbnail_url',
        'view_path',
        'config_schema_json',
        'is_featured',
        'status',
    ];

    /** @return array<int, array<string, mixed>> */
    public function findActiveWithCategory(): array
    {
        return Database::query(
            'SELECT t.*, c.name_id AS category_name_id, c.name_en AS category_name_en, c.slug AS category_slug
             FROM templates t
             INNER JOIN template_categories c ON c.id = t.category_id
             WHERE t.status = :status
               AND t.deleted_at IS NULL
               AND c.deleted_at IS NULL
             ORDER BY t.is_featured DESC, t.id DESC',
            ['status' => 'active']
        )->fetchAll();
    }
}
