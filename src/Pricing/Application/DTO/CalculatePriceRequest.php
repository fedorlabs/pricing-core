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

        #[Assert\NotBlank]
        public ?string $validFrom = null,

        public ?string $validTo = null,
    ) {}
}
