<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class OtpToken extends BaseModel
{
    protected string $table = 'otp_tokens';

    protected array $fillable = [
        'actor_type',
        'user_id',
        'admin_id',
        'identifier',
        'purpose',
        'otp_hash',
        'attempts',
        'max_attempts',
        'resend_count',
        'last_sent_at',
        'expires_at',
        'used_at',
        'ip_address',
    ];

    /** @return array<string, mixed>|null */
    public function findLatestActive(string $identifier, string $purpose, string $actorType = 'user'): ?array
    {
        $row = Database::query(
            'SELECT * FROM otp_tokens
             WHERE actor_type = :actor_type
               AND identifier = :identifier
               AND purpose = :purpose
               AND used_at IS NULL
               AND expires_at > NOW()
               AND attempts < max_attempts
             ORDER BY id DESC
             LIMIT 1',
            [
                'actor_type' => $actorType,
                'identifier' => $identifier,
                'purpose' => $purpose,
            ]
        )->fetch();

        return is_array($row) ? $row : null;
    }
}
