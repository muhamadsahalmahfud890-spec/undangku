<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class BlogArticle extends BaseModel
{
    protected string $table = 'blog_articles';
    protected bool $softDelete = true;

    protected array $fillable = [
        'category_id',
        'author_admin_id',
        'slug',
        'seo_title_id',
        'seo_title_en',
        'title_id',
        'title_en',
        'excerpt_id',
        'excerpt_en',
        'meta_description_id',
        'meta_description_en',
        'content_id',
        'content_en',
        'thumbnail_url',
        'status',
        'published_at',
        'view_count',
    ];

    /** @return array<string, mixed>|null */
    public function findPublishedBySlug(string $slug): ?array
    {
        $row = Database::query(
            'SELECT a.*, c.name_id AS category_name_id, c.name_en AS category_name_en, c.slug AS category_slug
             FROM blog_articles a
             INNER JOIN blog_categories c ON c.id = a.category_id
             WHERE a.slug = :slug
               AND a.status = :status
               AND a.deleted_at IS NULL
               AND c.deleted_at IS NULL
             LIMIT 1',
            ['slug' => trim($slug), 'status' => 'published']
        )->fetch();

        return is_array($row) ? $row : null;
    }
}
