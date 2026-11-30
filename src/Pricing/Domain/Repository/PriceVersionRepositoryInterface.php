<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Repository;

use App\Pricing\Domain\Entity\PriceVersion;
use App\Shared\Domain\ValueObject\Uuid;

interface PriceVersionRepositoryInterface
{
    public function save(PriceVersion $version, bool $flush = true): void;

    public function findByPriceId(Uuid $priceId): array;
}
