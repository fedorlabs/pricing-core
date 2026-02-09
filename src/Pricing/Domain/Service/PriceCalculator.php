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
     * @return array{price: Price, appliedRules: array<array{ruleId: string, ruleName: string, adjustment: int}>}
     */
    public function calculate(
        Uuid $productId,
        ?Uuid $customerId,
        Money $basePrice,
        array $rules,
        \DateTimeImmutable $validFrom,
        ?\DateTimeImmutable $validTo = null,
    ): array {
        $currentAmount = $basePrice;
        $appliedRules = [];

        foreach ($rules as $rule) {
            if (!$rule->isApplicable($productId, $customerId)) {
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
        );

        return ['price' => $price, 'appliedRules' => $appliedRules];
    }
}
