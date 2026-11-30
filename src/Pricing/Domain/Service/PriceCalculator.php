<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Service;

use App\Pricing\Domain\Entity\Price;
use App\Rule\Domain\Entity\PricingRule;
use App\Shared\Domain\ValueObject\Money;
use App\Shared\Domain\ValueObject\Uuid;

final class PriceCalculator
{
    /**
     * @param PricingRule[] $rules sorted by priority
     */
    public function calculate(
        Uuid $productId,
        ?Uuid $customerId,
        Money $basePrice,
        array $rules,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validTo = null,
        ?string $customerTier = null,
        ?int $quantity = null,
        int $previousVersion = 0,
    ): PriceCalculationResult {
        $currentAmount = $basePrice;
        $appliedRules = [];

        foreach ($rules as $rule) {
            if (!$rule->isApplicable($productId, $customerId, $customerTier, $quantity, $validFrom)) {
                continue;
            }

            $previousAmount = $currentAmount;
            $currentAmount = $rule->apply($currentAmount);

            $appliedRules[] = [
                'ruleId' => $rule->getId()->value,
                'ruleName' => $rule->getName(),
                'adjustment' => $currentAmount->amount - $previousAmount->amount,
            ];

            if ($rule->isOverride()) {
                break;
            }
        }

        $price = Price::create(
            $productId,
            $customerId,
            $basePrice,
            $currentAmount,
            $validFrom,
            $validTo,
            max(1, $previousVersion + 1),
        );

        return new PriceCalculationResult($price, $appliedRules);
    }
}
