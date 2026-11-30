<?php

declare(strict_types=1);

namespace App\Pricing\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CalculatePriceRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $productId,

        #[Assert\Uuid]
        public ?string $customerId = null,

        #[Assert\DateTime]
        public ?string $validFrom = null,

        #[Assert\DateTime]
        public ?string $validTo = null,

        #[Assert\Length(max: 50)]
        public ?string $customerTier = null,

        #[Assert\Positive]
        public ?int $quantity = null,
    ) {
    }
}
