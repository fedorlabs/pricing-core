<?php

declare(strict_types=1);

namespace App\Pricing\Application\DTO;

final readonly class PriceResponse
{
    public function __construct(
        public string $id,
        public string $productId,
        public ?string $customerId,
        public float $baseAmount,
        public float $finalAmount,
        public string $currency,
        public string $status,
        public string $validFrom,
        public ?string $validTo,
        public int $version,
        public array $appliedRules = [],
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            productId: $data['productId'],
            customerId: $data['customerId'],
            baseAmount: $data['baseAmount'],
            finalAmount: $data['finalAmount'],
            currency: $data['currency'],
            status: $data['status'],
            validFrom: $data['validFrom'],
            validTo: $data['validTo'],
            version: $data['version'],
            appliedRules: $data['appliedRules'] ?? [],
        );
    }
}
