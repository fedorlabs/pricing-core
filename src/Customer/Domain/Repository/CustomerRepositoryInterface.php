<?php

declare(strict_types=1);

namespace App\Customer\Domain\Repository;

use App\Customer\Domain\Entity\Customer;
use App\Shared\Domain\ValueObject\Uuid;

interface CustomerRepositoryInterface
{
    public function save(Customer $customer): void;

    public function findById(Uuid $id): ?Customer;

    public function findByExternalId(string $externalId): ?Customer;
}
