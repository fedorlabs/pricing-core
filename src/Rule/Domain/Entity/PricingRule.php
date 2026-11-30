<?php

declare(strict_types=1);

namespace App\Rule\Domain\Entity;

use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'pricing_rules')]
#[ORM\Index(columns: ['priority'], name: 'idx_rule_priority')]
#[ORM\Index(columns: ['is_active'], name: 'idx_rule_active')]
class PricingRule
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string', length: 30)]
    private string $type;

    #[ORM\Column(type: 'string', length: 30)]
    private string $calculationType;

    #[ORM\Column(type: 'integer')]
    private int $value;

    #[ORM\Column(type: 'integer')]
    private int $priority;

    #[ORM\Column(type: 'string', length: 36, nullable: true)]
    private ?string $productId;

    #[ORM\Column(type: 'string', length: 36, nullable: true)]
    private ?string $customerId;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $customerTier;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $minQuantity;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validTo;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        string $name,
        RuleType $type,
        CalculationType $calculationType,
        int $value,
        int $priority,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validTo = null,
        ?Uuid $productId = null,
        ?Uuid $customerId = null,
        ?string $customerTier = null,
        ?int $minQuantity = null,
    ) {
        $this->id = Uuid::generate()->value;
        $this->name = $name;
        $this->type = $type->value;
        $this->calculationType = $calculationType->value;
        $this->value = $value;
        $this->priority = $priority;
        $this->productId = $productId?->value;
        $this->customerId = $customerId?->value;
        $this->customerTier = $customerTier;
        $this->minQuantity = $minQuantity;
        $this->validFrom = $validFrom;
        $this->validTo = $validTo;
        $this->isActive = true;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public static function create(
        string $name,
        RuleType $type,
        CalculationType $calculationType,
        int $value,
        int $priority,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validTo = null,
        ?Uuid $productId = null,
        ?Uuid $customerId = null,
        ?string $customerTier = null,
        ?int $minQuantity = null,
    ): self {
        if ($priority < 0 || $priority > 1000) {
            throw new \DomainException('Priority must be between 0 and 1000');
        }

        if (CalculationType::PERCENTAGE === $calculationType && ($value < 0 || $value > 10000)) {
            throw new \DomainException('Percentage value must be between 0 and 10000 (basis points)');
        }

        if (null !== $minQuantity && $minQuantity < 1) {
            throw new \DomainException('Minimum quantity must be at least 1');
        }

        return new self($name, $type, $calculationType, $value, $priority, $validFrom, $validTo, $productId, $customerId, $customerTier, $minQuantity);
    }

    public function apply(Money $amount): Money
    {
        $ruleType = RuleType::from($this->type);
        $calcType = CalculationType::from($this->calculationType);

        return match ($ruleType) {
            RuleType::DISCOUNT => $this->applyDiscount($amount, $calcType),
            RuleType::SURCHARGE => $this->applySurcharge($amount, $calcType),
            RuleType::OVERRIDE => $this->applyOverride($amount),
        };
    }

    private function applyDiscount(Money $amount, CalculationType $calcType): Money
    {
        $discount = match ($calcType) {
            CalculationType::PERCENTAGE => $amount->percentage($this->value / 100),
            CalculationType::FIXED_AMOUNT => new Money($this->value, $amount->currency),
        };

        if ($discount->isGreaterThan($amount)) {
            return new Money(0, $amount->currency);
        }

        return $amount->subtract($discount);
    }

    private function applySurcharge(Money $amount, CalculationType $calcType): Money
    {
        $surcharge = match ($calcType) {
            CalculationType::PERCENTAGE => $amount->percentage($this->value / 100),
            CalculationType::FIXED_AMOUNT => new Money($this->value, $amount->currency),
        };

        return $amount->add($surcharge);
    }

    private function applyOverride(Money $amount): Money
    {
        return new Money($this->value, $amount->currency);
    }

    public function isApplicable(
        Uuid $productId,
        ?Uuid $customerId,
        ?string $customerTier = null,
        ?int $quantity = null,
        ?\DateTimeImmutable $at = null,
    ): bool {
        if (!$this->isActive) {
            return false;
        }

        $at ??= new \DateTimeImmutable();
        if ($at < $this->validFrom) {
            return false;
        }
        if (null !== $this->validTo && $at > $this->validTo) {
            return false;
        }

        if (null !== $this->productId && $this->productId !== $productId->value) {
            return false;
        }

        if (null !== $this->customerId && (null === $customerId || $this->customerId !== $customerId->value)) {
            return false;
        }

        if (null !== $this->customerTier && $this->customerTier !== $customerTier) {
            return false;
        }

        if (null !== $this->minQuantity && (null === $quantity || $quantity < $this->minQuantity)) {
            return false;
        }

        return true;
    }

    public function isOverride(): bool
    {
        return $this->type === RuleType::OVERRIDE->value;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function activate(): void
    {
        $this->isActive = true;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return Uuid::fromString($this->id);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): RuleType
    {
        return RuleType::from($this->type);
    }

    public function getCalculationType(): CalculationType
    {
        return CalculationType::from($this->calculationType);
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function getProductId(): ?Uuid
    {
        return $this->productId ? Uuid::fromString($this->productId) : null;
    }

    public function getCustomerId(): ?Uuid
    {
        return $this->customerId ? Uuid::fromString($this->customerId) : null;
    }

    public function getCustomerTier(): ?string
    {
        return $this->customerTier;
    }

    public function getMinQuantity(): ?int
    {
        return $this->minQuantity;
    }

    public function getValidFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function getValidTo(): ?\DateTimeImmutable
    {
        return $this->validTo;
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
