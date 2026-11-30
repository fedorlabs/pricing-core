<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\ValueObject;

use App\Shared\Domain\ValueObject\Uuid;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UuidTest extends TestCase
{
    #[Test]
    public function itGeneratesUuid(): void
    {
        $uuid = Uuid::generate();

        self::assertNotEmpty($uuid->value);
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $uuid->value,
        );
    }

    #[Test]
    public function itCreatesFromValidString(): void
    {
        $value = '550e8400-e29b-41d4-a716-446655440000';
        $uuid = Uuid::fromString($value);

        self::assertSame($value, $uuid->value);
    }

    #[Test]
    public function itRejectsInvalidString(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Uuid::fromString('not-a-uuid');
    }

    #[Test]
    public function itChecksEquality(): void
    {
        $value = '550e8400-e29b-41d4-a716-446655440000';
        $a = Uuid::fromString($value);
        $b = Uuid::fromString($value);

        self::assertTrue($a->equals($b));
    }

    #[Test]
    public function itConvertsToString(): void
    {
        $value = '550e8400-e29b-41d4-a716-446655440000';
        $uuid = Uuid::fromString($value);

        self::assertSame($value, (string) $uuid);
    }

    #[Test]
    public function generatedUuidsAreUnique(): void
    {
        $a = Uuid::generate();
        $b = Uuid::generate();

        self::assertFalse($a->equals($b));
    }
}
