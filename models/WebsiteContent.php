<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class WebsiteContent extends BaseModel
{
    protected string $table = 'website_contents';

    protected array $fillable = [
        'section_key',
        'content_key',
        'value_id',
        'value_en',
        'content_type',
        'is_active',
        'updated_by_admin_id',
    ];

    /** @return array<int, array<string, mixed>> */
    public function findBySection(string $sectionKey): array
    {
        return Database::query(
            'SELECT * FROM website_contents
             WHERE section_key = :section_key AND is_active = 1
             ORDER BY id ASC',
            ['section_key' => $sectionKey]
        )->fetchAll();
    }
}
