<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class InvitationPhoto extends BaseModel
{
    protected string $table = 'invitation_photos';

    protected array $fillable = [
        'invitation_id',
        'photo_type',
        'file_path',
        'caption',
        'sort_order',
    ];
}
