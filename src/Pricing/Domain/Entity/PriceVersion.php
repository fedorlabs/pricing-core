<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'price_versions')]
#[ORM\Index(columns: ['price_id'], name: 'idx_version_price')]
class PriceVersion
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 36)]
    private string $priceId;

    #[ORM\Column(type: 'integer')]
    private int $version;

    #[ORM\Column(type: 'integer')]
    private int $amount;

    #[ORM\Column(type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validTo;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $changeReason;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $createdBy;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        Uuid $priceId,
        int $version,
        Money $amount,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validTo = null,
        ?string $changeReason = null,
        ?string $createdBy = null,
    ) {
        $this->id = Uuid::generate()->value;
        $this->priceId = $priceId->value;
        $this->version = $version;
        $this->amount = $amount->amount;
        $this->currency = $amount->currency;
        $this->validFrom = $validFrom;
        $this->validTo = $validTo;
        $this->changeReason = $changeReason;
        $this->createdBy = $createdBy;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return Uuid::fromString($this->id);
    }

    public function getPriceId(): Uuid
    {
        return Uuid::fromString($this->priceId);
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getAmount(): Money
    {
        return new Money($this->amount, $this->currency);
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidTo(): ?\DateTimeImmutable
    {
        return $this->validTo;
    }

    public function getChangeReason(): ?string
    {
        return $this->changeReason;
    }

    public function getCreatedBy(): ?string
    {
        return $this->createdBy;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
