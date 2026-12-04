<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Admin extends BaseModel
{
    protected string $table = 'admins';
    protected bool $softDelete = true;

    protected array $fillable = [
        'name',
        'email',
        'password_hash',
        'role',
        'is_active',
        'last_login_at',
    ];

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->findOneBy('email', strtolower(trim($email)));
    }
}
