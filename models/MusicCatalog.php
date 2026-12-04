<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class MusicCatalog extends BaseModel
{
    protected string $table = 'music_catalog';
    protected bool $softDelete = true;

    protected array $fillable = [
        'title',
        'artist',
        'genre',
        'audio_url',
        'duration_seconds',
        'is_active',
    ];
}
