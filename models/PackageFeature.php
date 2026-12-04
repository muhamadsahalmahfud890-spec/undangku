<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class PackageFeature extends BaseModel
{
    protected string $table = 'package_features';

    protected array $fillable = [
        'package_id',
        'feature_key',
        'label_id',
        'label_en',
        'feature_value',
        'is_included',
        'sort_order',
    ];
}
