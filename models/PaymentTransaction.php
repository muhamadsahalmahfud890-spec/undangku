<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class PaymentTransaction extends BaseModel
{
    protected string $table = 'payment_transactions';

    protected array $fillable = [
        'order_id',
        'user_id',
        'transaction_code',
        'payment_method',
        'payment_channel',
        'amount',
        'currency',
        'status',
        'paid_at',
        'verified_at',
        'verified_by_admin_id',
        'admin_note',
    ];

    /** @return array<string, mixed>|null */
    public function findByTransactionCode(string $code): ?array
    {
        return $this->findOneBy('transaction_code', trim($code));
    }
}
