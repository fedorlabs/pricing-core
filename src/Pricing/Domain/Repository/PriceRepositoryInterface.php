<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Repository;

use App\Pricing\Domain\Entity\Price;
use App\Shared\Domain\ValueObject\Uuid;

interface PriceRepositoryInterface
{
    public function save(Price $price, bool $flush = true): void;

    public function findById(Uuid $id): ?Price;

    public function findActiveByProductAndCustomer(Uuid $productId, ?Uuid $customerId): ?Price;

    public function findActiveByProductAndCustomerForUpdate(Uuid $productId, ?Uuid $customerId): ?Price;

    public function findHistoryByProductAndCustomer(Uuid $productId, ?Uuid $customerId, int $limit = 50): array;

    public function findOverlapping(Uuid $productId, ?Uuid $customerId, \DateTimeImmutable $validFrom, ?\DateTimeImmutable $validTo): array;
}
