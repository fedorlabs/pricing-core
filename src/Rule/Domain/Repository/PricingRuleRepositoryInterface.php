<?php

declare(strict_types=1);

namespace App\Rule\Domain\Repository;

use App\Rule\Domain\Entity\PricingRule;
use App\Shared\Domain\ValueObject\Uuid;

interface PricingRuleRepositoryInterface
{
    public function save(PricingRule $rule): void;

    public function findById(Uuid $id): ?PricingRule;

    public function findActiveByProductAndCustomer(Uuid $productId, ?Uuid $customerId, \DateTimeImmutable $asOf): array;

    public function findConflicting(PricingRule $rule): array;

    public function findAll(int $limit = 50, int $offset = 0): array;
}
