<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Event;

final readonly class PriceCalculated
{
    public function __construct(
        public string $priceId,
        public string $productId,
        public ?string $customerId,
        public int $baseAmount,
        public int $finalAmount,
        public string $currency,
        public array $appliedRules,
        public \DateTimeImmutable $calculatedAt,
    ) {
    }
}
