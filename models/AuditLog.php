<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class AuditLog extends BaseModel
{
    protected string $table = 'audit_logs';

    protected array $fillable = [
        'actor_type',
        'actor_id',
        'action',
        'entity_type',
        'entity_id',
        'old_values_json',
        'new_values_json',
        'ip_address',
        'user_agent',
    ];
}
