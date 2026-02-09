<?php

declare(strict_types=1);

namespace App\Tests\Unit\Pricing\Domain\Entity;

use App\Pricing\Domain\Entity\Price;
use App\Pricing\Domain\Entity\PriceStatus;
use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PriceTest extends TestCase
{
    #[Test]
    public function it_creates_price_in_draft_status(): void
    {
        $price = Price::create(
            productId: Uuid::generate(),
            customerId: null,
            baseAmount: new Money(10000, 'USD'),
            finalAmount: new Money(8500, 'USD'),
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        self::assertSame(PriceStatus::DRAFT, $price->getStatus());
        self::assertSame(1, $price->getVersion());
        self::assertSame(10000, $price->getBaseAmount()->amount);
        self::assertSame(8500, $price->getFinalAmount()->amount);
        self::assertNull($price->getCustomerId());
    }

    #[Test]
    public function it_publishes_draft_price(): void
    {
        $price = Price::create(
            productId: Uuid::generate(),
            customerId: null,
            baseAmount: new Money(10000, 'USD'),
            finalAmount: new Money(10000, 'USD'),
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        $price->publish();

        self::assertSame(PriceStatus::ACTIVE, $price->getStatus());
    }

    #[Test]
    public function it_expires_price(): void
    {
        $price = Price::create(
            productId: Uuid::generate(),
            customerId: null,
            baseAmount: new Money(10000, 'USD'),
            finalAmount: new Money(10000, 'USD'),
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        $price->publish();
        $price->expire();

        self::assertSame(PriceStatus::EXPIRED, $price->getStatus());
        self::assertNotNull($price->getValidTo());
    }

    #[Test]
    public function it_creates_new_version(): void
    {
        $price = Price::create(
            productId: Uuid::generate(),
            customerId: null,
            baseAmount: new Money(10000, 'USD'),
            finalAmount: new Money(10000, 'USD'),
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        $newVersion = $price->newVersion(
            new Money(9000, 'USD'),
            new \DateTimeImmutable('2024-06-01'),
        );

        self::assertSame(2, $newVersion->getVersion());
        self::assertSame(9000, $newVersion->getFinalAmount()->amount);
        self::assertSame(PriceStatus::DRAFT, $newVersion->getStatus());
        self::assertFalse($price->getId()->equals($newVersion->getId()));
    }

    #[Test]
    public function it_assigns_customer_specific_price(): void
    {
        $customerId = Uuid::generate();

        $price = Price::create(
            productId: Uuid::generate(),
            customerId: $customerId,
            baseAmount: new Money(10000, 'USD'),
            finalAmount: new Money(7500, 'USD'),
            validFrom: new \DateTimeImmutable('2024-01-01'),
        );

        self::assertNotNull($price->getCustomerId());
        self::assertTrue($customerId->equals($price->getCustomerId()));
    }
}
