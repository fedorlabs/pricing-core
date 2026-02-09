<?php

declare(strict_types=1);

namespace App\Rule\Domain\Service;

use App\Rule\Domain\Entity\PricingRule;
use App\Rule\Domain\Entity\RuleConflict;
use App\Shared\Domain\ValueObject\DateRange;

final class ConflictDetector
{
    /**
     * @param PricingRule[] $existingRules
     * @return RuleConflict[]
     */
    public function detect(PricingRule $newRule, array $existingRules): array
    {
        $conflicts = [];

        foreach ($existingRules as $existing) {
            if ($this->hasConflict($newRule, $existing)) {
                $conflicts[] = new RuleConflict(
                    $newRule->getId(),
                    $existing->getId(),
                    $this->describeConflict($newRule, $existing),
                );
            }
        }

        return $conflicts;
    }

    private function hasConflict(PricingRule $a, PricingRule $b): bool
    {
        if ($a->getId()->equals($b->getId())) {
            return false;
        }

        if ($a->getPriority() !== $b->getPriority()) {
            return false;
        }

        if ($a->getType() !== $b->getType()) {
            return false;
        }

        $rangeA = new DateRange($a->getValidFrom(), $a->getValidTo());
        $rangeB = new DateRange($b->getValidFrom(), $b->getValidTo());

        if (!$rangeA->overlaps($rangeB)) {
            return false;
        }

        $sameProduct = $this->sameScope($a->getProductId()?->value, $b->getProductId()?->value);
        $sameCustomer = $this->sameScope($a->getCustomerId()?->value, $b->getCustomerId()?->value);

        return $sameProduct && $sameCustomer;
    }

    private function sameScope(?string $a, ?string $b): bool
    {
        if ($a === null && $b === null) {
            return true;
        }

        return $a === $b;
    }

    private function describeConflict(PricingRule $a, PricingRule $b): string
    {
        return sprintf(
            'Rules "%s" and "%s" conflict: same priority (%d), type (%s), overlapping date range and scope',
            $a->getName(),
            $b->getName(),
            $a->getPriority(),
            $a->getType()->value,
        );
    }
}
