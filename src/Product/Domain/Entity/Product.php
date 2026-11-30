<?php

declare(strict_types=1);

namespace App\Product\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'products')]
#[ORM\UniqueConstraint(name: 'uniq_product_sku', columns: ['sku'])]
class Product
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 100, unique: true)]
    private string $sku;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'integer')]
    private int $basePrice;

    #[ORM\Column(type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    private function __construct(string $sku, string $name, Money $basePrice)
    {
        $this->id = Uuid::generate()->value;
        $this->sku = $sku;
        $this->name = $name;
        $this->basePrice = $basePrice->amount;
        $this->currency = $basePrice->currency;
        $this->isActive = true;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public static function create(string $sku, string $name, Money $basePrice): self
    {
        if ('' === trim($sku)) {
            throw new \DomainException('Product SKU cannot be empty');
        }
        if ('' === trim($name)) {
            throw new \DomainException('Product name cannot be empty');
        }

        return new self($sku, $name, $basePrice);
    }

    public function updateBasePrice(Money $newPrice): void
    {
        $this->basePrice = $newPrice->amount;
        $this->currency = $newPrice->currency;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function deactivate(): void
    {
        $this->isActive = false;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return Uuid::fromString($this->id);
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getBasePrice(): Money
    {
        return new Money($this->basePrice, $this->currency);
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
