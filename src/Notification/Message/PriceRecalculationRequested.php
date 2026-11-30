<?php

declare(strict_types=1);

namespace App\Notification\Message;

final readonly class PriceRecalculationRequested
{
    public function __construct(
        public string $productId,
        public ?string $customerId,
        public string $reason,
        public \DateTimeImmutable $requestedAt,
    ) {
    }
}
