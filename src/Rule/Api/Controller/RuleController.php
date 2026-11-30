<?php

declare(strict_types=1);

namespace App\Rule\Api\Controller;

use App\Pricing\Application\DTO\CreatePricingRuleRequest;
use App\Rule\Application\Service\RuleService;
use App\Shared\Domain\Exception\ConflictException;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api')]
final readonly class RuleController
{
    public function __construct(
        private RuleService $ruleService,
        private ValidatorInterface $validator,
    ) {
    }

    #[Route('/prices/rules', methods: ['POST'])]
    public function createRule(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (null === $data) {
            return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $dto = new CreatePricingRuleRequest(
            name: $data['name'] ?? '',
            type: $data['type'] ?? '',
            calculationType: $data['calculation_type'] ?? '',
            value: (int) ($data['value'] ?? 0),
            priority: (int) ($data['priority'] ?? 0),
            validFrom: $data['valid_from'] ?? '',
            validTo: $data['valid_to'] ?? null,
            productId: $data['product_id'] ?? null,
            customerId: $data['customer_id'] ?? null,
            customerTier: $data['customer_tier'] ?? null,
            minQuantity: isset($data['min_quantity']) ? (int) $data['min_quantity'] : null,
        );

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[$error->getPropertyPath()] = $error->getMessage();
            }

            return new JsonResponse(['errors' => $messages], Response::HTTP_BAD_REQUEST);
        }

        try {
            $rule = $this->ruleService->createRule($dto);

            return new JsonResponse([
                'id' => $rule->getId()->value,
                'name' => $rule->getName(),
                'type' => $rule->getType()->value,
                'calculation_type' => $rule->getCalculationType()->value,
                'value' => $rule->getValue(),
                'priority' => $rule->getPriority(),
                'product_id' => $rule->getProductId()?->value,
                'customer_id' => $rule->getCustomerId()?->value,
                'valid_from' => $rule->getValidFrom()->format(\DateTimeInterface::ATOM),
                'valid_to' => $rule->getValidTo()?->format(\DateTimeInterface::ATOM),
                'is_active' => $rule->isActive(),
            ], Response::HTTP_CREATED);
        } catch (ConflictException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        } catch (DomainException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}
