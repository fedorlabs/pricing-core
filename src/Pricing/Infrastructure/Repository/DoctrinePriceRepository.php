<?php

declare(strict_types=1);

namespace App\Pricing\Infrastructure\Repository;

use App\Pricing\Domain\Entity\Price;
use App\Pricing\Domain\Entity\PriceStatus;
use App\Pricing\Domain\Repository\PriceRepositoryInterface;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrinePriceRepository implements PriceRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    public function save(Price $price): void
    {
        $this->em->persist($price);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?Price
    {
        return $this->em->find(Price::class, $id->value);
    }

    public function findActiveByProductAndCustomer(Uuid $productId, ?Uuid $customerId): ?Price
    {
        $qb = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Price::class, 'p')
            ->where('p.productId = :productId')
            ->andWhere('p.status = :status')
            ->setParameter('productId', $productId->value)
            ->setParameter('status', PriceStatus::ACTIVE->value)
            ->orderBy('p.version', 'DESC')
            ->setMaxResults(1);

        if ($customerId !== null) {
            $qb->andWhere('p.customerId = :customerId')
                ->setParameter('customerId', $customerId->value);
        } else {
            $qb->andWhere('p.customerId IS NULL');
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findHistoryByProductAndCustomer(Uuid $productId, ?Uuid $customerId, int $limit = 50): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Price::class, 'p')
            ->where('p.productId = :productId')
            ->setParameter('productId', $productId->value)
            ->orderBy('p.version', 'DESC')
            ->setMaxResults($limit);

        if ($customerId !== null) {
            $qb->andWhere('p.customerId = :customerId')
                ->setParameter('customerId', $customerId->value);
        } else {
            $qb->andWhere('p.customerId IS NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function findOverlapping(Uuid $productId, ?Uuid $customerId, \DateTimeImmutable $validFrom, ?\DateTimeImmutable $validTo): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Price::class, 'p')
            ->where('p.productId = :productId')
            ->andWhere('p.status = :status')
            ->setParameter('productId', $productId->value)
            ->setParameter('status', PriceStatus::ACTIVE->value);

        if ($customerId !== null) {
            $qb->andWhere('p.customerId = :customerId')
                ->setParameter('customerId', $customerId->value);
        } else {
            $qb->andWhere('p.customerId IS NULL');
        }

        $qb->andWhere('p.validFrom <= :validTo OR :validTo IS NULL')
            ->andWhere('p.validTo IS NULL OR p.validTo >= :validFrom')
            ->setParameter('validFrom', $validFrom)
            ->setParameter('validTo', $validTo);

        return $qb->getQuery()->getResult();
    }
}
