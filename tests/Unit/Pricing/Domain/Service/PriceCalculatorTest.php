<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Domain\Service;

use App\Pricing\Domain\Service\PriceCalculator;
use App\Rule\Domain\Entity\CalculationType;
use App\Rule\Domain\Entity\PricingRule;
use App\Rule\Domain\Entity\RuleType;
use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    private PriceCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new PriceCalculator();
    }

    #[Test]
    public function it_calculates_price_without_rules(): void
    {
        $basePrice = new Money(10000, 'USD');

        $result = $this->calculator->calculate(
            Uuid::generate(),
            null,
            $basePrice,
            [],
            new \DateTimeImmutable(),
        );

        self::assertSame(10000, $result['price']->getFinalAmount()->amount);
        self::assertEmpty($result['appliedRules']);
    }

    #[Test]
    public function it_applies_percentage_discount(): void
    {
        $productId = Uuid::generate();
        $basePrice = new Money(10000, 'USD');

        $rule = PricingRule::create(
            name: '10% discount',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000, // 10.00% in basis points
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $this->calculator->calculate(
            $productId,
            null,
            $basePrice,
            [$rule],
            new \DateTimeImmutable(),
        );

        self::assertSame(9000, $result['price']->getFinalAmount()->amount);
        self::assertCount(1, $result['appliedRules']);
    }

    #[Test]
    public function it_applies_fixed_surcharge(): void
    {
        $productId = Uuid::generate();
        $basePrice = new Money(10000, 'USD');

        $rule = PricingRule::create(
            name: '$5 surcharge',
            type: RuleType::SURCHARGE,
            calculationType: CalculationType::FIXED_AMOUNT,
            value: 500,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $this->calculator->calculate(
            $productId,
            null,
            $basePrice,
            [$rule],
            new \DateTimeImmutable(),
        );

        self::assertSame(10500, $result['price']->getFinalAmount()->amount);
    }

    #[Test]
    public function it_applies_override_and_stops(): void
    {
        $productId = Uuid::generate();
        $basePrice = new Money(10000, 'USD');

        $override = PricingRule::create(
            name: 'Fixed price',
            type: RuleType::OVERRIDE,
            calculationType: CalculationType::FIXED_AMOUNT,
            value: 7500,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $discount = PricingRule::create(
            name: 'Should not apply',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 5000,
            priority: 2,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $this->calculator->calculate(
            $productId,
            null,
            $basePrice,
            [$override, $discount],
            new \DateTimeImmutable(),
        );

        self::assertSame(7500, $result['price']->getFinalAmount()->amount);
        self::assertCount(1, $result['appliedRules']);
    }

    #[Test]
    public function it_applies_multiple_rules_in_order(): void
    {
        $productId = Uuid::generate();
        $basePrice = new Money(10000, 'USD');

        $discount = PricingRule::create(
            name: '10% discount',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $surcharge = PricingRule::create(
            name: '$2 handling',
            type: RuleType::SURCHARGE,
            calculationType: CalculationType::FIXED_AMOUNT,
            value: 200,
            priority: 2,
            validFrom: new \DateTimeImmutable('-1 day'),
        );

        $result = $this->calculator->calculate(
            $productId,
            null,
            $basePrice,
            [$discount, $surcharge],
            new \DateTimeImmutable(),
        );

        // 10000 - 10% = 9000, then + 200 = 9200
        self::assertSame(9200, $result['price']->getFinalAmount()->amount);
        self::assertCount(2, $result['appliedRules']);
    }

    #[Test]
    public function it_skips_rules_not_applicable_to_product(): void
    {
        $productId = Uuid::generate();
        $otherProductId = Uuid::generate();
        $basePrice = new Money(10000, 'USD');

        $rule = PricingRule::create(
            name: 'Other product discount',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 5000,
            priority: 1,
            validFrom: new \DateTimeImmutable('-1 day'),
            productId: $otherProductId,
        );

        $result = $this->calculator->calculate(
            $productId,
            null,
            $basePrice,
            [$rule],
            new \DateTimeImmutable(),
        );

        self::assertSame(10000, $result['price']->getFinalAmount()->amount);
        self::assertEmpty($result['appliedRules']);
    }
}
