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
        'base_price',
        'description_id',
        'description_en',
        'preview_url',
        'thumbnail_url',
        'view_path',
        'config_schema_json',
        'status',
    ];

    /** @return array<int, array<string, mixed>> */
    public function findActiveWithCategory(): array
    {
        return $this->searchCatalog('', '', 'newest');
    }

    /**
     * Pencarian katalog template aktif (pencarian nama, filter kategori, pengurutan terbaru/harga).
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchCatalog(string $search = '', string $categorySlug = '', string $sort = 'newest', int $limit = 100): array
    {
        $where = [
            "t.status = 'active'",
            't.deleted_at IS NULL',
            'c.deleted_at IS NULL',
            'c.is_active = 1',
        ];
        $params = [];

        if ($search !== '') {
            $where[] = '(t.name_id LIKE :q1 OR t.name_en LIKE :q2)';
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }

        if ($categorySlug !== '') {
            $where[] = 'c.slug = :cat_slug';
            $params['cat_slug'] = $categorySlug;
        }

        $orderSql = match ($sort) {
            'price_asc' => 't.base_price ASC, t.id DESC',
            'price_desc' => 't.base_price DESC, t.id DESC',
            default => 't.id DESC',
        };

        $limit = max(1, min(200, $limit));
        $sql = 'SELECT t.*, c.name_id AS category_name_id, c.name_en AS category_name_en, c.slug AS category_slug
                FROM templates t
                INNER JOIN template_categories c ON c.id = t.category_id
                WHERE ' . implode(' AND ', $where) . "
                ORDER BY {$orderSql}
                LIMIT {$limit}";

        return Database::query($sql, $params)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findActiveBySlug(string $slug): ?array
    {
        $row = Database::query(
            "SELECT t.*, c.name_id AS category_name_id, c.name_en AS category_name_en, c.slug AS category_slug
             FROM templates t
             INNER JOIN template_categories c ON c.id = t.category_id
             WHERE t.slug = :slug
               AND t.status = 'active'
               AND t.deleted_at IS NULL
               AND c.deleted_at IS NULL
             LIMIT 1",
            ['slug' => trim($slug)]
        )->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public function findBySlugWithCategory(string $slug): ?array
    {
        $row = Database::query(
            'SELECT t.*, c.name_id AS category_name_id, c.name_en AS category_name_en, c.slug AS category_slug
             FROM templates t
             INNER JOIN template_categories c ON c.id = t.category_id
             WHERE t.slug = :slug
               AND t.deleted_at IS NULL
             LIMIT 1',
            ['slug' => trim($slug)]
        )->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int, int> $tagIds
     */
    public function syncTags(int $templateId, array $tagIds): void
    {
        Database::query('DELETE FROM template_tag_map WHERE template_id = :id', ['id' => $templateId]);

        $cleanIds = array_unique(array_filter(array_map('intval', $tagIds), static fn (int $id): bool => $id > 0));
        foreach ($cleanIds as $tagId) {
            Database::query(
                'INSERT IGNORE INTO template_tag_map (template_id, tag_id) VALUES (:template_id, :tag_id)',
                ['template_id' => $templateId, 'tag_id' => $tagId]
            );
        }
    }
}
