<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class User extends BaseModel
{
    protected string $table = 'users';
    protected bool $softDelete = true;

    protected array $fillable = [
        'uuid',
        'full_name',
        'email',
        'phone',
        'password_hash',
        'google_id',
        'auth_provider',
        'avatar_url',
        'preferred_lang',
        'two_factor_enabled',
        'email_verified_at',
        'status',
        'last_login_at',
    ];

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->findOneBy('email', strtolower(trim($email)));
    }

    /** @return array<string, mixed>|null */
    public function findByGoogleId(string $googleId): ?array
    {
        return $this->findOneBy('google_id', $googleId);
    }
}
