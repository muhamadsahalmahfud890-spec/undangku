<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class LiveChatMessage extends BaseModel
{
    protected string $table = 'live_chat_messages';

    protected array $fillable = [
        'conversation_id',
        'sender_type',
        'sender_user_id',
        'sender_admin_id',
        'message',
        'is_read',
        'read_at',
    ];
}
