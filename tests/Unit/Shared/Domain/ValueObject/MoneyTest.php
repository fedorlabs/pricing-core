<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\ValueObject;

use App\Shared\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[Test]
    public function it_creates_money_from_cents(): void
    {
        $money = new Money(1000, 'USD');

        self::assertSame(1000, $money->amount);
        self::assertSame('USD', $money->currency);
    }

    #[Test]
    public function it_creates_money_from_float(): void
    {
        $money = Money::fromFloat(10.50, 'EUR');

        self::assertSame(1050, $money->amount);
        self::assertSame('EUR', $money->currency);
    }

    #[Test]
    public function it_converts_to_float(): void
    {
        $money = new Money(1050, 'USD');

        self::assertSame(10.50, $money->toFloat());
    }

    #[Test]
    public function it_rejects_negative_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Money(-100, 'USD');
    }

    #[Test]
    public function it_adds_money(): void
    {
        $a = new Money(1000, 'USD');
        $b = new Money(500, 'USD');

        $result = $a->add($b);

        self::assertSame(1500, $result->amount);
    }

    #[Test]
    public function it_subtracts_money(): void
    {
        $a = new Money(1000, 'USD');
        $b = new Money(300, 'USD');

        $result = $a->subtract($b);

        self::assertSame(700, $result->amount);
    }

    #[Test]
    public function it_rejects_subtraction_resulting_in_negative(): void
    {
        $a = new Money(100, 'USD');
        $b = new Money(500, 'USD');

        $this->expectException(\InvalidArgumentException::class);
        $a->subtract($b);
    }

    #[Test]
    public function it_rejects_operations_with_different_currencies(): void
    {
        $usd = new Money(1000, 'USD');
        $eur = new Money(1000, 'EUR');

        $this->expectException(\InvalidArgumentException::class);
        $usd->add($eur);
    }

    #[Test]
    public function it_multiplies_by_factor(): void
    {
        $money = new Money(1000, 'USD');

        $result = $money->multiplyBy(1.5);

        self::assertSame(1500, $result->amount);
    }

    #[Test]
    public function it_calculates_percentage(): void
    {
        $money = new Money(10000, 'USD');

        $result = $money->percentage(15);

        self::assertSame(1500, $result->amount);
    }

    #[Test]
    public function it_checks_equality(): void
    {
        $a = new Money(1000, 'USD');
        $b = new Money(1000, 'USD');
        $c = new Money(2000, 'USD');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    #[Test]
    public function it_compares_greater_than(): void
    {
        $a = new Money(2000, 'USD');
        $b = new Money(1000, 'USD');

        self::assertTrue($a->isGreaterThan($b));
        self::assertFalse($b->isGreaterThan($a));
    }

    #[Test]
    public function it_checks_zero(): void
    {
        self::assertTrue((new Money(0, 'USD'))->isZero());
        self::assertFalse((new Money(1, 'USD'))->isZero());
    }
}
