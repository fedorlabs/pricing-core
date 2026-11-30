<?php

declare(strict_types=1);

namespace App\Customer\Domain\Entity;

use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'customers')]
#[ORM\UniqueConstraint(name: 'uniq_customer_external_id', columns: ['external_id'])]
class Customer
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 100, unique: true)]
    private string $externalId;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string', length: 50)]
    private string $tier;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    private function __construct(string $externalId, string $name, CustomerTier $tier)
    {
        $this->id = Uuid::generate()->value;
        $this->externalId = $externalId;
        $this->name = $name;
        $this->tier = $tier->value;
        $this->isActive = true;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public static function create(string $externalId, string $name, CustomerTier $tier = CustomerTier::STANDARD): self
    {
        if ('' === trim($externalId)) {
            throw new \DomainException('Customer external ID cannot be empty');
        }

        return new self($externalId, $name, $tier);
    }

    public function upgradeTier(CustomerTier $tier): void
    {
        $this->tier = $tier->value;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return Uuid::fromString($this->id);
    }

    public function getExternalId(): string
    {
        return $this->externalId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTier(): CustomerTier
    {
        return CustomerTier::from($this->tier);
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
