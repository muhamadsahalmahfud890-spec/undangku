<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class AuthRateLimit extends BaseModel
{
    protected string $table = 'auth_rate_limits';

    protected array $fillable = [
        'action_key',
        'ip_address',
        'identifier',
        'attempts',
        'first_attempt_at',
        'locked_until',
    ];
}
