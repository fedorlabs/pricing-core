<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Event;

final readonly class PriceVersionPublished
{
    public function __construct(
        public string $priceId,
        public string $productId,
        public ?string $customerId,
        public int $version,
        public int $amount,
        public string $currency,
        public \DateTimeImmutable $validFrom,
        public ?\DateTimeImmutable $validTo,
        public \DateTimeImmutable $publishedAt,
    ) {
    }
}
