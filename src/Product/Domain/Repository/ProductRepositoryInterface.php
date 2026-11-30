<?php

declare(strict_types=1);

namespace App\Product\Domain\Repository;

use App\Product\Domain\Entity\Product;
use App\Shared\Domain\ValueObject\Uuid;

interface ProductRepositoryInterface
{
    public function save(Product $product): void;

    public function findById(Uuid $id): ?Product;

    public function findBySku(string $sku): ?Product;
}
