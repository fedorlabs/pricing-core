<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Service;

use App\Pricing\Domain\Entity\Price;

final readonly class PriceCalculationResult
{
    /**
     * @param array<array{ruleId: string, ruleName: string, adjustment: int}> $appliedRules
     */
    public function __construct(
        public Price $price,
        public array $appliedRules,
    ) {
    }
}
