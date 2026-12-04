<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;
use Core\Database;

final class Voucher extends BaseModel
{
    protected string $table = 'vouchers';
    protected bool $softDelete = true;

    protected array $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'max_discount_amount',
        'min_order_amount',
        'usage_limit',
        'used_count',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    /** @return array<string, mixed>|null */
    public function findActiveByCode(string $code): ?array
    {
        $row = Database::query(
            'SELECT * FROM vouchers
             WHERE code = :code
               AND is_active = 1
               AND deleted_at IS NULL
               AND (starts_at IS NULL OR starts_at <= NOW())
               AND (ends_at IS NULL OR ends_at >= NOW())
               AND (usage_limit IS NULL OR used_count < usage_limit)
             LIMIT 1',
            ['code' => strtoupper(trim($code))]
        )->fetch();

        return is_array($row) ? $row : null;
    }
}
