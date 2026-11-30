<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Repository;

use App\Product\Domain\Entity\Product;
use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineProductRepository implements ProductRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function save(Product $product): void
    {
        $this->em->persist($product);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?Product
    {
        return $this->em->find(Product::class, $id->value);
    }

    public function findBySku(string $sku): ?Product
    {
        return $this->em->getRepository(Product::class)->findOneBy(['sku' => $sku]);
    }
}
