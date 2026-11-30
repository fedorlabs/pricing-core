<?php

declare(strict_types=1);

namespace App\Pricing\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreatePricingRuleRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $name,

        #[Assert\NotBlank]
        #[Assert\Choice(choices: ['discount', 'surcharge', 'override'])]
        public string $type,

        #[Assert\NotBlank]
        #[Assert\Choice(choices: ['percentage', 'fixed_amount'])]
        public string $calculationType,

        #[Assert\NotBlank]
        #[Assert\Positive]
        public int $value,

        #[Assert\NotBlank]
        #[Assert\Range(min: 0, max: 1000)]
        public int $priority,

        #[Assert\NotBlank]
        #[Assert\DateTime]
        public string $validFrom,

        #[Assert\DateTime]
        public ?string $validTo = null,

        #[Assert\Uuid]
        public ?string $productId = null,

        #[Assert\Uuid]
        public ?string $customerId = null,

        #[Assert\Length(max: 50)]
        public ?string $customerTier = null,

        #[Assert\Positive]
        public ?int $minQuantity = null,
    ) {
    }
}
