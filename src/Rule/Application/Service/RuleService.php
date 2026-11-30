<?php

declare(strict_types=1);

namespace App\Rule\Application\Service;

use App\Pricing\Application\DTO\CreatePricingRuleRequest;
use App\Rule\Domain\Entity\CalculationType;
use App\Rule\Domain\Entity\PricingRule;
use App\Rule\Domain\Entity\RuleType;
use App\Rule\Domain\Repository\PricingRuleRepositoryInterface;
use App\Rule\Domain\Service\ConflictDetector;
use App\Shared\Domain\Exception\ConflictException;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\ValueObject\DateRange;
use App\Shared\Domain\ValueObject\Uuid;

final readonly class RuleService
{
    public function __construct(
        private PricingRuleRepositoryInterface $ruleRepository,
        private ConflictDetector $conflictDetector,
    ) {
    }

    public function createRule(CreatePricingRuleRequest $request): PricingRule
    {
        $validFrom = $this->parseDateRequired($request->validFrom, 'valid_from');
        $validTo = $this->parseDateOptional($request->validTo, 'valid_to');

        try {
            new DateRange($validFrom, $validTo);
        } catch (\InvalidArgumentException $e) {
            throw new DomainException($e->getMessage());
        }

        $rule = PricingRule::create(
            name: $request->name,
            type: RuleType::from($request->type),
            calculationType: CalculationType::from($request->calculationType),
            value: $request->value,
            priority: $request->priority,
            validFrom: $validFrom,
            validTo: $validTo,
            productId: $request->productId ? Uuid::fromString($request->productId) : null,
            customerId: $request->customerId ? Uuid::fromString($request->customerId) : null,
            customerTier: $request->customerTier,
            minQuantity: $request->minQuantity,
        );

        $existingRules = $this->ruleRepository->findConflicting($rule);
        $conflicts = $this->conflictDetector->detect($rule, $existingRules);

        if (count($conflicts) > 0) {
            $messages = array_map(fn ($c) => $c->reason, $conflicts);
            throw new ConflictException('Rule conflicts detected: '.implode('; ', $messages));
        }

        $this->ruleRepository->save($rule);

        return $rule;
    }

    private function parseDateRequired(string $value, string $field): \DateTimeImmutable
    {
        if ('' === $value) {
            throw new DomainException(sprintf('%s is required', $field));
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception $e) {
            throw new DomainException(sprintf('%s must be a valid datetime', $field));
        }
    }

    private function parseDateOptional(?string $value, string $field): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception $e) {
            throw new DomainException(sprintf('%s must be a valid datetime', $field));
        }
    }
}
