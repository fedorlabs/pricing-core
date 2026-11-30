<?php

declare(strict_types=1);

namespace App\Rule\Infrastructure\Repository;

use App\Rule\Domain\Entity\PricingRule;
use App\Rule\Domain\Repository\PricingRuleRepositoryInterface;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrinePricingRuleRepository implements PricingRuleRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function save(PricingRule $rule): void
    {
        $this->em->persist($rule);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?PricingRule
    {
        return $this->em->find(PricingRule::class, $id->value);
    }

    public function findActiveByProductAndCustomer(Uuid $productId, ?Uuid $customerId, \DateTimeImmutable $asOf): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('r')
            ->from(PricingRule::class, 'r')
            ->where('r.isActive = :active')
            ->andWhere('r.validFrom <= :asOf')
            ->andWhere('r.validTo IS NULL OR r.validTo >= :asOf')
            ->setParameter('active', true)
            ->setParameter('asOf', $asOf)
            ->orderBy('r.priority', 'ASC')
            ->addOrderBy('r.createdAt', 'ASC');

        $qb->andWhere(
            $qb->expr()->orX(
                $qb->expr()->isNull('r.productId'),
                $qb->expr()->eq('r.productId', ':productId'),
            )
        )->setParameter('productId', $productId->value);

        if (null !== $customerId) {
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->isNull('r.customerId'),
                    $qb->expr()->eq('r.customerId', ':customerId'),
                )
            )->setParameter('customerId', $customerId->value);
        }

        return $qb->getQuery()->getResult();
    }

    public function findConflicting(PricingRule $rule): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('r')
            ->from(PricingRule::class, 'r')
            ->where('r.isActive = :active')
            ->andWhere('r.priority = :priority')
            ->andWhere('r.type = :type')
            ->setParameter('active', true)
            ->setParameter('priority', $rule->getPriority())
            ->setParameter('type', $rule->getType()->value);

        $qb->andWhere('r.validFrom <= :validTo OR :validTo IS NULL')
            ->andWhere('r.validTo IS NULL OR r.validTo >= :validFrom')
            ->setParameter('validFrom', $rule->getValidFrom())
            ->setParameter('validTo', $rule->getValidTo());

        if (null !== $rule->getProductId()) {
            $qb->andWhere('r.productId = :productId')
                ->setParameter('productId', $rule->getProductId()->value);
        } else {
            $qb->andWhere('r.productId IS NULL');
        }

        if (null !== $rule->getCustomerId()) {
            $qb->andWhere('r.customerId = :customerId')
                ->setParameter('customerId', $rule->getCustomerId()->value);
        } else {
            $qb->andWhere('r.customerId IS NULL');
        }

        if (null !== $rule->getCustomerTier()) {
            $qb->andWhere('r.customerTier = :customerTier')
                ->setParameter('customerTier', $rule->getCustomerTier());
        } else {
            $qb->andWhere('r.customerTier IS NULL');
        }

        if (null !== $rule->getMinQuantity()) {
            $qb->andWhere('r.minQuantity = :minQuantity')
                ->setParameter('minQuantity', $rule->getMinQuantity());
        } else {
            $qb->andWhere('r.minQuantity IS NULL');
        }

        return $qb->getQuery()->getResult();
    }

    public function findAll(int $limit = 50, int $offset = 0): array
    {
        return $this->em->getRepository(PricingRule::class)
            ->findBy([], ['priority' => 'ASC', 'createdAt' => 'ASC'], $limit, $offset);
    }
}
