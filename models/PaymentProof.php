<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class PaymentProof extends BaseModel
{
    protected string $table = 'payment_proofs';

    protected array $fillable = [
        'payment_transaction_id',
        'order_id',
        'uploaded_by_user_id',
        'storage_driver',
        'object_path',
        'public_url',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'verification_status',
        'rejection_reason',
        'reviewed_by_admin_id',
        'reviewed_at',
    ];
}
