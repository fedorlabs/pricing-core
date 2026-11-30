<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'prices')]
#[ORM\Index(columns: ['product_id', 'customer_id'], name: 'idx_price_product_customer')]
#[ORM\Index(columns: ['status'], name: 'idx_price_status')]
class Price
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 36)]
    private string $productId;

    #[ORM\Column(type: 'string', length: 36, nullable: true)]
    private ?string $customerId;

    #[ORM\Column(type: 'integer')]
    private int $baseAmount;

    #[ORM\Column(type: 'integer')]
    private int $finalAmount;

    #[ORM\Column(type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(type: 'string', length: 20)]
    private string $status;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validTo;

    #[ORM\Column(type: 'integer')]
    private int $version;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        Uuid $id,
        Uuid $productId,
        ?Uuid $customerId,
        Money $baseAmount,
        Money $finalAmount,
        PriceStatus $status,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validTo,
        int $version = 1,
    ) {
        $this->id = $id->value;
        $this->productId = $productId->value;
        $this->customerId = $customerId?->value;
        $this->baseAmount = $baseAmount->amount;
        $this->finalAmount = $finalAmount->amount;
        $this->currency = $baseAmount->currency;
        $this->status = $status->value;
        $this->validFrom = $validFrom;
        $this->validTo = $validTo;
        if ($version < 1) {
            throw new \DomainException('Price version must be at least 1');
        }
        $this->version = $version;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public static function create(
        Uuid $productId,
        ?Uuid $customerId,
        Money $baseAmount,
        Money $finalAmount,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validTo = null,
        int $version = 1,
    ): self {
        return new self(
            Uuid::generate(),
            $productId,
            $customerId,
            $baseAmount,
            $finalAmount,
            PriceStatus::DRAFT,
            $validFrom,
            $validTo,
            $version,
        );
    }

    public function publish(): void
    {
        if ($this->status !== PriceStatus::ACTIVE->value && $this->status !== PriceStatus::DRAFT->value) {
            throw new \DomainException('Only draft or active prices can be published');
        }

        $this->status = PriceStatus::ACTIVE->value;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function expire(): void
    {
        $this->status = PriceStatus::EXPIRED->value;
        $this->validTo = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function scheduleExpiry(\DateTimeImmutable $validTo): void
    {
        if ($validTo < $this->validFrom) {
            throw new \DomainException('Expiry date cannot be before validFrom');
        }

        $this->validTo = $validTo;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function newVersion(Money $finalAmount, \DateTimeImmutable $validFrom, ?\DateTimeImmutable $validTo = null): self
    {
        $new = new self(
            Uuid::generate(),
            Uuid::fromString($this->productId),
            $this->customerId ? Uuid::fromString($this->customerId) : null,
            new Money($this->baseAmount, $this->currency),
            $finalAmount,
            PriceStatus::DRAFT,
            $validFrom,
            $validTo,
            $this->version + 1,
        );

        return $new;
    }

    public function getId(): Uuid
    {
        return Uuid::fromString($this->id);
    }

    public function getProductId(): Uuid
    {
        return Uuid::fromString($this->productId);
    }

    public function getCustomerId(): ?Uuid
    {
        return $this->customerId ? Uuid::fromString($this->customerId) : null;
    }

    public function getBaseAmount(): Money
    {
        return new Money($this->baseAmount, $this->currency);
    }

    public function getFinalAmount(): Money
    {
        return new Money($this->finalAmount, $this->currency);
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getStatus(): PriceStatus
    {
        return PriceStatus::from($this->status);
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidTo(): ?\DateTimeImmutable
    {
        return $this->validTo;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function isActive(): bool
    {
        if ($this->status !== PriceStatus::ACTIVE->value) {
            return false;
        }

        $now = new \DateTimeImmutable();
        if ($now < $this->validFrom) {
            return false;
        }

        if (null !== $this->validTo && $now > $this->validTo) {
            return false;
        }

        return true;
    }
}
