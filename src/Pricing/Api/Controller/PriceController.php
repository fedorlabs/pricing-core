<?php

declare(strict_types=1);

namespace App\Pricing\Api\Controller;

use App\Pricing\Application\DTO\CalculatePriceRequest;
use App\Pricing\Application\Service\PricingService;
use App\Shared\Domain\Exception\EntityNotFoundException;
use App\Shared\Domain\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api')]
final readonly class PriceController
{
    public function __construct(
        private PricingService $pricingService,
        private ValidatorInterface $validator,
    ) {}

    #[Route('/prices/calculate', methods: ['POST'])]
    public function calculate(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if ($data === null) {
            return new JsonResponse(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
        }

        $dto = new CalculatePriceRequest(
            productId: $data['product_id'] ?? '',
            customerId: $data['customer_id'] ?? null,
            validFrom: $data['valid_from'] ?? null,
            validTo: $data['valid_to'] ?? null,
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
            $response = $this->pricingService->calculate($dto);
            return new JsonResponse([
                'id' => $response->id,
                'product_id' => $response->productId,
                'customer_id' => $response->customerId,
                'base_amount' => $response->baseAmount,
                'final_amount' => $response->finalAmount,
                'currency' => $response->currency,
                'status' => $response->status,
                'valid_from' => $response->validFrom,
                'valid_to' => $response->validTo,
                'version' => $response->version,
                'applied_rules' => $response->appliedRules,
            ], Response::HTTP_CREATED);
        } catch (EntityNotFoundException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/prices/{productId}/{customerId}', methods: ['GET'], defaults: ['customerId' => null])]
    public function getPrice(string $productId, ?string $customerId): JsonResponse
    {
        try {
            $productUuid = Uuid::fromString($productId);
            $customerUuid = $customerId ? Uuid::fromString($customerId) : null;
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => 'Invalid UUID format'], Response::HTTP_BAD_REQUEST);
        }

        $price = $this->pricingService->getPrice($productUuid, $customerUuid);
        if ($price === null) {
            return new JsonResponse(['error' => 'Price not found'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'id' => $price->id,
            'product_id' => $price->productId,
            'customer_id' => $price->customerId,
            'base_amount' => $price->baseAmount,
            'final_amount' => $price->finalAmount,
            'currency' => $price->currency,
            'status' => $price->status,
            'valid_from' => $price->validFrom,
            'valid_to' => $price->validTo,
            'version' => $price->version,
        ]);
    }

    #[Route('/prices/history', methods: ['GET'])]
    public function getHistory(Request $request): JsonResponse
    {
        $productId = $request->query->get('product_id');
        $customerId = $request->query->get('customer_id');
        $limit = (int) $request->query->get('limit', '50');

        if ($productId === null) {
            return new JsonResponse(['error' => 'product_id is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $productUuid = Uuid::fromString($productId);
            $customerUuid = $customerId ? Uuid::fromString($customerId) : null;
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => 'Invalid UUID format'], Response::HTTP_BAD_REQUEST);
        }

        $history = $this->pricingService->getHistory($productUuid, $customerUuid, $limit);

        return new JsonResponse([
            'items' => array_map(fn($p) => [
                'id' => $p->id,
                'product_id' => $p->productId,
                'customer_id' => $p->customerId,
                'base_amount' => $p->baseAmount,
                'final_amount' => $p->finalAmount,
                'currency' => $p->currency,
                'status' => $p->status,
                'valid_from' => $p->validFrom,
                'valid_to' => $p->validTo,
                'version' => $p->version,
            ], $history),
            'total' => count($history),
        ]);
    }
}
