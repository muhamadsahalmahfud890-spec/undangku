<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class Package extends BaseModel
{
    protected string $table = 'packages';
    protected bool $softDelete = true;

    protected array $fillable = [
        'code',
        'name_id',
        'name_en',
        'slug',
        'description_id',
        'description_en',
        'price',
        'discount_price',
        'currency',
        'duration_days',
        'max_invitations',
        'max_photos',
        'sort_order',
        'is_recommended',
        'status',
    ];

    /** @return array<string, mixed>|null */
    public function findWithFeatures(int $packageId): ?array
    {
        $package = $this->find($packageId);
        if ($package === null) {
            return null;
        }

        $featureModel = new PackageFeature();
        $package['features'] = $featureModel->findAll(['package_id' => $packageId], 'sort_order ASC');

        return $package;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllActiveWithFeatures(): array
    {
        $packages = $this->findAll(['status' => 'active'], 'sort_order ASC', 50);
        $featureModel = new PackageFeature();

        foreach ($packages as &$pkg) {
            $pkg['features'] = $featureModel->findAll(['package_id' => (int) $pkg['id']], 'sort_order ASC');
        }
        unset($pkg);

        return $packages;
    }
}
