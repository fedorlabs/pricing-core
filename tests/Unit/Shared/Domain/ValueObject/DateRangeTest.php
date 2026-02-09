<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\ValueObject;

use App\Shared\Domain\ValueObject\DateRange;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DateRangeTest extends TestCase
{
    #[Test]
    public function it_creates_open_ended_range(): void
    {
        $range = new DateRange(new \DateTimeImmutable('2024-01-01'));

        self::assertNull($range->to);
    }

    #[Test]
    public function it_rejects_end_before_start(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DateRange(
            new \DateTimeImmutable('2024-12-01'),
            new \DateTimeImmutable('2024-01-01'),
        );
    }

    #[Test]
    public function it_checks_contains(): void
    {
        $range = new DateRange(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31'),
        );

        self::assertTrue($range->contains(new \DateTimeImmutable('2024-06-15')));
        self::assertFalse($range->contains(new \DateTimeImmutable('2025-01-01')));
        self::assertFalse($range->contains(new \DateTimeImmutable('2023-12-31')));
    }

    #[Test]
    public function it_detects_overlapping_ranges(): void
    {
        $a = new DateRange(
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-06-30'),
        );
        $b = new DateRange(
            new \DateTimeImmutable('2024-03-01'),
            new \DateTimeImmutable('2024-09-30'),
        );
        $c = new DateRange(
            new \DateTimeImmutable('2024-07-01'),
            new \DateTimeImmutable('2024-12-31'),
        );

        self::assertTrue($a->overlaps($b));
        self::assertFalse($a->overlaps($c));
    }

    #[Test]
    public function open_ended_ranges_always_overlap_future(): void
    {
        $a = new DateRange(new \DateTimeImmutable('2024-01-01'));
        $b = new DateRange(
            new \DateTimeImmutable('2025-01-01'),
            new \DateTimeImmutable('2025-12-31'),
        );

        self::assertTrue($a->overlaps($b));
    }
}
