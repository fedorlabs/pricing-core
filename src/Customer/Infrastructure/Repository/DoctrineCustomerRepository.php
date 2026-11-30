<?php

declare(strict_types=1);

namespace App\Customer\Infrastructure\Repository;

use App\Customer\Domain\Entity\Customer;
use App\Customer\Domain\Repository\CustomerRepositoryInterface;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineCustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function save(Customer $customer): void
    {
        $this->em->persist($customer);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?Customer
    {
        return $this->em->find(Customer::class, $id->value);
    }

    public function findByExternalId(string $externalId): ?Customer
    {
        return $this->em->getRepository(Customer::class)->findOneBy(['externalId' => $externalId]);
    }
}
