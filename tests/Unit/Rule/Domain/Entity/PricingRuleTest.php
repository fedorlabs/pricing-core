<?php

declare(strict_types=1);

namespace App\Tests\Unit\Rule\Domain\Entity;

use App\Rule\Domain\Entity\CalculationType;
use App\Rule\Domain\Entity\PricingRule;
use App\Rule\Domain\Entity\RuleType;
use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PricingRuleTest extends TestCase
{
    #[Test]
    public function itAppliesPercentageDiscount(): void
    {
        $rule = PricingRule::create(
            name: '10% off',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $rule->apply(new Money(10000, 'USD'));

        self::assertSame(9000, $result->amount);
    }

    #[Test]
    public function itAppliesFixedDiscount(): void
    {
        $rule = PricingRule::create(
            name: '$5 off',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::FIXED_AMOUNT,
            value: 500,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $rule->apply(new Money(10000, 'USD'));

        self::assertSame(9500, $result->amount);
    }

    #[Test]
    public function itAppliesPercentageSurcharge(): void
    {
        $rule = PricingRule::create(
            name: '15% markup',
            type: RuleType::SURCHARGE,
            calculationType: CalculationType::PERCENTAGE,
            value: 1500,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $rule->apply(new Money(10000, 'USD'));

        self::assertSame(11500, $result->amount);
    }

    #[Test]
    public function itAppliesOverride(): void
    {
        $rule = PricingRule::create(
            name: 'Set to $75',
            type: RuleType::OVERRIDE,
            calculationType: CalculationType::FIXED_AMOUNT,
            value: 7500,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $rule->apply(new Money(10000, 'USD'));

        self::assertSame(7500, $result->amount);
        self::assertTrue($rule->isOverride());
    }

    #[Test]
    public function itChecksApplicabilityByProduct(): void
    {
        $targetProduct = Uuid::generate();

        $rule = PricingRule::create(
            name: 'Product specific',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
            productId: $targetProduct,
        );

        self::assertTrue($rule->isApplicable($targetProduct, null));
        self::assertFalse($rule->isApplicable(Uuid::generate(), null));
    }

    #[Test]
    public function itChecksApplicabilityByDateRange(): void
    {
        $rule = PricingRule::create(
            name: 'Future rule',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('+30 days'),
        );

        self::assertFalse($rule->isApplicable(Uuid::generate(), null));
    }

    #[Test]
    public function itChecksApplicabilityByCustomerTier(): void
    {
        $rule = PricingRule::create(
            name: 'Tiered rule',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
            customerTier: 'gold',
        );

        self::assertTrue($rule->isApplicable(Uuid::generate(), null, 'gold'));
        self::assertFalse($rule->isApplicable(Uuid::generate(), null, 'silver'));
        self::assertFalse($rule->isApplicable(Uuid::generate(), null));
    }

    #[Test]
    public function itChecksApplicabilityByMinQuantity(): void
    {
        $rule = PricingRule::create(
            name: 'Bulk rule',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
            minQuantity: 5,
        );

        self::assertFalse($rule->isApplicable(Uuid::generate(), null, null, 3));
        self::assertTrue($rule->isApplicable(Uuid::generate(), null, null, 5));
        self::assertFalse($rule->isApplicable(Uuid::generate(), null, null, null));
    }

    #[Test]
    public function itRejectsInvalidPriority(): void
    {
        $this->expectException(\DomainException::class);

        PricingRule::create(
            name: 'Bad priority',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1001,
            validFrom: new \DateTimeImmutable(),
        );
    }

    #[Test]
    public function itDeactivatesAndActivates(): void
    {
        $rule = PricingRule::create(
            name: 'Toggle rule',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        self::assertTrue($rule->isActive());

        $rule->deactivate();
        self::assertFalse($rule->isActive());
        self::assertFalse($rule->isApplicable(Uuid::generate(), null));

        $rule->activate();
        self::assertTrue($rule->isActive());
    }

    #[Test]
    public function discountDoesNotGoBelowZero(): void
    {
        $rule = PricingRule::create(
            name: 'Huge discount',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::FIXED_AMOUNT,
            value: 99999,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $rule->apply(new Money(1000, 'USD'));

        self::assertSame(0, $result->amount);
    }
}
