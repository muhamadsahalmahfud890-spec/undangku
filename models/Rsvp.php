<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Rsvp extends BaseModel
{
    protected string $table = 'rsvps';

    protected array $fillable = [
        'invitation_id',
        'guest_name',
        'guest_phone',
        'guest_email',
        'attendance_status',
        'guest_count',
        'message',
        'ip_address',
        'verification_token_hash',
    ];
}
