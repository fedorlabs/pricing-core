<?php

declare(strict_types=1);

namespace App\Tests\Unit\Rule\Domain\Service;

use App\Rule\Domain\Entity\CalculationType;
use App\Rule\Domain\Entity\PricingRule;
use App\Rule\Domain\Entity\RuleType;
use App\Rule\Domain\Service\ConflictDetector;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConflictDetectorTest extends TestCase
{
    private ConflictDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new ConflictDetector();
    }

    #[Test]
    public function itDetectsConflictForSamePriorityAndType(): void
    {
        $ruleA = PricingRule::create(
            name: 'Rule A',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-01-01'),
            validTo: new \DateTimeImmutable('2024-12-31'),
        );

        $ruleB = PricingRule::create(
            name: 'Rule B',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 500,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-06-01'),
            validTo: new \DateTimeImmutable('2025-06-30'),
        );

        $conflicts = $this->detector->detect($ruleA, [$ruleB]);

        self::assertCount(1, $conflicts);
        self::assertStringContainsString('conflict', $conflicts[0]->reason);
    }

    #[Test]
    public function itIgnoresDifferentPriorities(): void
    {
        $ruleA = PricingRule::create(
            name: 'Rule A',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        $ruleB = PricingRule::create(
            name: 'Rule B',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 500,
            priority: 2,
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        $conflicts = $this->detector->detect($ruleA, [$ruleB]);

        self::assertEmpty($conflicts);
    }

    #[Test]
    public function itIgnoresNonOverlappingDateRanges(): void
    {
        $ruleA = PricingRule::create(
            name: 'Rule A',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-01-01'),
            validTo: new \DateTimeImmutable('2024-06-30'),
        );

        $ruleB = PricingRule::create(
            name: 'Rule B',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 500,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-07-01'),
            validTo: new \DateTimeImmutable('2024-12-31'),
        );

        $conflicts = $this->detector->detect($ruleA, [$ruleB]);

        self::assertEmpty($conflicts);
    }

    #[Test]
    public function itIgnoresDifferentRuleTypes(): void
    {
        $ruleA = PricingRule::create(
            name: 'Rule A',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        $ruleB = PricingRule::create(
            name: 'Rule B',
            type: RuleType::SURCHARGE,
            calculationType: CalculationType::PERCENTAGE,
            value: 500,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        $conflicts = $this->detector->detect($ruleA, [$ruleB]);

        self::assertEmpty($conflicts);
    }

    #[Test]
    public function itIgnoresDifferentCustomerTiers(): void
    {
        $ruleA = PricingRule::create(
            name: 'Rule A',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 1000,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-01-01'),
            customerTier: 'gold',
        );

        $ruleB = PricingRule::create(
            name: 'Rule B',
            type: RuleType::DISCOUNT,
            calculationType: CalculationType::PERCENTAGE,
            value: 500,
            priority: 1,
            validFrom: new \DateTimeImmutable('2024-01-01'),
            customerTier: 'silver',
        );

        $conflicts = $this->detector->detect($ruleA, [$ruleB]);

        self::assertEmpty($conflicts);
    }
}
