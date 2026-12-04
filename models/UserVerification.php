<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class UserVerification extends BaseModel
{
    protected string $table = 'user_verifications';

    protected array $fillable = [
        'user_id',
        'verification_type',
        'token_hash',
        'expires_at',
        'verified_at',
    ];

    /** @return array<string, mixed>|null */
    public function findValidToken(string $tokenHash): ?array
    {
        $row = Database::query(
            'SELECT * FROM user_verifications
             WHERE token_hash = :token_hash
               AND verified_at IS NULL
               AND expires_at > NOW()
             LIMIT 1',
            ['token_hash' => $tokenHash]
        )->fetch();

        return is_array($row) ? $row : null;
    }
}
