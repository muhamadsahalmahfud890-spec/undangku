<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Notification extends BaseModel
{
    protected string $table = 'notifications';

    protected array $fillable = [
        'user_id',
        'admin_id',
        'channel',
        'type',
        'title',
        'message',
        'action_url',
        'is_read',
        'read_at',
        'sent_at',
    ];
}
