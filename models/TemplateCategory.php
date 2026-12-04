<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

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

    /**
     * Mengambil kategori aktif diurutkan berdasarkan abjad.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllActiveAlphabetical(string $lang = 'id'): array
    {
        $col = $lang === 'en' ? 'name_en' : 'name_id';
        return Database::query(
            "SELECT * FROM template_categories
             WHERE is_active = 1 AND deleted_at IS NULL
             ORDER BY {$col} ASC"
        )->fetchAll();
    }
}
