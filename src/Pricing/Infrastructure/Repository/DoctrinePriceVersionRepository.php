<?php

declare(strict_types=1);

namespace App\Pricing\Infrastructure\Repository;

use App\Pricing\Domain\Entity\PriceVersion;
use App\Pricing\Domain\Repository\PriceVersionRepositoryInterface;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrinePriceVersionRepository implements PriceVersionRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function save(PriceVersion $version, bool $flush = true): void
    {
        $this->em->persist($version);
        if ($flush) {
            $this->em->flush();
        }
    }

    public function findByPriceId(Uuid $priceId): array
    {
        return $this->em->getRepository(PriceVersion::class)
            ->findBy(['priceId' => $priceId->value], ['version' => 'DESC']);
    }
}
