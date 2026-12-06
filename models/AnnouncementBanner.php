<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class AnnouncementBanner extends BaseModel
{
    protected string $table = 'announcement_banners';

    protected array $fillable = [
        'title_id',
        'title_en',
        'content_id',
        'content_en',
        'starts_at',
        'ends_at',
        'is_active',
        'created_by_admin_id',
    ];

    /** @return array<string, mixed>|null */
    public function findCurrentActive(): ?array
    {
        $row = Database::query(
            'SELECT * FROM announcement_banners
             WHERE is_active = 1
               AND starts_at <= NOW()
               AND ends_at >= NOW()
             ORDER BY id DESC
             LIMIT 1'
        )->fetch();

        return is_array($row) ? $row : null;
    }
}
