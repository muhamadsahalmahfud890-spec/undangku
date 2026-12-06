<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class LiveChatConversation extends BaseModel
{
    protected string $table = 'live_chat_conversations';

    protected array $fillable = [
        'conversation_code',
        'user_id',
        'guest_name',
        'guest_email',
        'guest_token_hash',
        'assigned_admin_id',
        'subject',
        'status',
        'last_message_at',
        'closed_at',
        'reopened_at',
    ];
}
