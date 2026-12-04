<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Invitation extends BaseModel
{
    protected string $table = 'invitations';
    protected bool $softDelete = true;

    protected array $fillable = [
        'order_id',
        'package_id',
        'user_id',
        'template_id',
        'music_id',
        'slug',
        'title',
        'groom_name',
        'groom_father',
        'groom_mother',
        'bride_name',
        'bride_father',
        'bride_mother',
        'opening_quote',
        'love_story_json',
        'contact_info_json',
        'translations_json',
        'default_lang',
        'cover_image_url',
        'custom_settings_json',
        'status',
        'published_at',
        'expires_at',
        'rsvp_deadline',
        'rsvp_max_guests',
        'view_count',
        'deleted_at',
        'purge_after',
    ];

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        return $this->findOneBy('slug', trim($slug));
    }
}
