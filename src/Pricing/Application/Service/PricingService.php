<?php

declare(strict_types=1);

namespace App\Pricing\Application\Service;

use App\Pricing\Application\DTO\CalculatePriceRequest;
use App\Pricing\Application\DTO\PriceResponse;
use App\Pricing\Domain\Entity\Price;
use App\Pricing\Domain\Entity\PriceVersion;
use App\Pricing\Domain\Event\PriceCalculated;
use App\Pricing\Domain\Event\PriceVersionPublished;
use App\Pricing\Domain\Repository\PriceRepositoryInterface;
use App\Pricing\Domain\Repository\PriceVersionRepositoryInterface;
use App\Pricing\Domain\Service\PriceCalculator;
use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Rule\Domain\Repository\PricingRuleRepositoryInterface;
use App\Shared\Domain\Exception\EntityNotFoundException;
use App\Shared\Domain\ValueObject\Uuid;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class PricingService
{
    public function __construct(
        private PriceCalculator $calculator,
        private PriceRepositoryInterface $priceRepository,
        private PriceVersionRepositoryInterface $versionRepository,
        private ProductRepositoryInterface $productRepository,
        private PricingRuleRepositoryInterface $ruleRepository,
        private MessageBusInterface $messageBus,
    ) {}

    public function calculate(CalculatePriceRequest $request): PriceResponse
    {
        $productId = Uuid::fromString($request->productId);
        $customerId = $request->customerId ? Uuid::fromString($request->customerId) : null;
        $validFrom = new \DateTimeImmutable($request->validFrom ?? 'now');
        $validTo = $request->validTo ? new \DateTimeImmutable($request->validTo) : null;

        $product = $this->productRepository->findById($productId);
        if ($product === null) {
            throw EntityNotFoundException::forEntity('Product', $request->productId);
        }

        $rules = $this->ruleRepository->findActiveByProductAndCustomer($productId, $customerId);

        usort($rules, fn($a, $b) => $a->getPriority() <=> $b->getPriority());

        $result = $this->calculator->calculate(
            $productId,
            $customerId,
            $product->getBasePrice(),
            $rules,
            $validFrom,
            $validTo,
        );

        /** @var Price $price */
        $price = $result['price'];
        $appliedRules = $result['appliedRules'];

        $existingPrice = $this->priceRepository->findActiveByProductAndCustomer($productId, $customerId);
        if ($existingPrice !== null) {
            $existingPrice->expire();
            $this->priceRepository->save($existingPrice);
        }

        $price->publish();
        $this->priceRepository->save($price);

        $version = new PriceVersion(
            $price->getId(),
            $price->getVersion(),
            $price->getFinalAmount(),
            $validFrom,
            $validTo,
            'Price calculated',
        );
        $this->versionRepository->save($version);

        $this->messageBus->dispatch(new PriceCalculated(
            priceId: $price->getId()->value,
            productId: $price->getProductId()->value,
            customerId: $price->getCustomerId()?->value,
            baseAmount: $price->getBaseAmount()->amount,
            finalAmount: $price->getFinalAmount()->amount,
            currency: $price->getCurrency(),
            appliedRules: $appliedRules,
            calculatedAt: new \DateTimeImmutable(),
        ));

        $this->messageBus->dispatch(new PriceVersionPublished(
            priceId: $price->getId()->value,
            productId: $price->getProductId()->value,
            customerId: $price->getCustomerId()?->value,
            version: $price->getVersion(),
            amount: $price->getFinalAmount()->amount,
            currency: $price->getCurrency(),
            validFrom: $validFrom,
            validTo: $validTo,
            publishedAt: new \DateTimeImmutable(),
        ));

        return new PriceResponse(
            id: $price->getId()->value,
            productId: $price->getProductId()->value,
            customerId: $price->getCustomerId()?->value,
            baseAmount: $price->getBaseAmount()->toFloat(),
            finalAmount: $price->getFinalAmount()->toFloat(),
            currency: $price->getCurrency(),
            status: $price->getStatus()->value,
            validFrom: $price->getValidFrom()->format(\DateTimeInterface::ATOM),
            validTo: $price->getValidTo()?->format(\DateTimeInterface::ATOM),
            version: $price->getVersion(),
            appliedRules: $appliedRules,
        );
    }

    public function recalculate(Uuid $productId, ?Uuid $customerId): PriceResponse
    {
        return $this->calculate(new CalculatePriceRequest(
            productId: $productId->value,
            customerId: $customerId?->value,
        ));
    }

    public function getPrice(Uuid $productId, ?Uuid $customerId): ?PriceResponse
    {
        $price = $this->priceRepository->findActiveByProductAndCustomer($productId, $customerId);
        if ($price === null) {
            return null;
        }

        return new PriceResponse(
            id: $price->getId()->value,
            productId: $price->getProductId()->value,
            customerId: $price->getCustomerId()?->value,
            baseAmount: $price->getBaseAmount()->toFloat(),
            finalAmount: $price->getFinalAmount()->toFloat(),
            currency: $price->getCurrency(),
            status: $price->getStatus()->value,
            validFrom: $price->getValidFrom()->format(\DateTimeInterface::ATOM),
            validTo: $price->getValidTo()?->format(\DateTimeInterface::ATOM),
            version: $price->getVersion(),
        );
    }

    public function getHistory(Uuid $productId, ?Uuid $customerId, int $limit = 50): array
    {
        $prices = $this->priceRepository->findHistoryByProductAndCustomer($productId, $customerId, $limit);

        return array_map(fn(Price $price) => new PriceResponse(
            id: $price->getId()->value,
            productId: $price->getProductId()->value,
            customerId: $price->getCustomerId()?->value,
            baseAmount: $price->getBaseAmount()->toFloat(),
            finalAmount: $price->getFinalAmount()->toFloat(),
            currency: $price->getCurrency(),
            status: $price->getStatus()->value,
            validFrom: $price->getValidFrom()->format(\DateTimeInterface::ATOM),
            validTo: $price->getValidTo()?->format(\DateTimeInterface::ATOM),
            version: $price->getVersion(),
        ), $prices);
    }
}
