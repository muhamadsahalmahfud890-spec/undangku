<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class GuestbookEntry extends BaseModel
{
    protected string $table = 'guestbook_entries';
    protected bool $softDelete = true;

    protected array $fillable = [
        'invitation_id',
        'sender_name',
        'sender_relation',
        'message',
        'is_approved',
        'ip_address',
    ];
}
