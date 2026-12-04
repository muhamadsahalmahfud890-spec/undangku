<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Order extends BaseModel
{
    protected string $table = 'orders';
    protected bool $softDelete = true;

    protected array $fillable = [
        'order_number',
        'order_type',
        'user_id',
        'package_id',
        'template_id',
        'renewal_invitation_id',
        'voucher_id',
        'voucher_code_snapshot',
        'subtotal_amount',
        'discount_amount',
        'total_amount',
        'currency',
        'status',
        'notes',
        'expires_at',
        'paid_at',
        'verified_by_admin_id',
    ];

    /** @return array<string, mixed>|null */
    public function findByOrderNumber(string $orderNumber): ?array
    {
        return $this->findOneBy('order_number', trim($orderNumber));
    }

    /** @return array<string, mixed>|null */
    public function findWithItems(int $orderId): ?array
    {
        $order = $this->find($orderId);
        if ($order === null) {
            return null;
        }

        $itemModel = new OrderItem();
        $order['items'] = $itemModel->findAll(['order_id' => $orderId], 'id ASC');

        return $order;
    }
}
