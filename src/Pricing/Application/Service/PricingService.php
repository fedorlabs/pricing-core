<?php

declare(strict_types=1);

namespace App\Pricing\Application\Service;

use App\Customer\Domain\Repository\CustomerRepositoryInterface;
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
use App\Shared\Domain\Exception\ConflictException;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\EntityNotFoundException;
use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class PricingService
{
    public function __construct(
        private PriceCalculator $calculator,
        private PriceRepositoryInterface $priceRepository,
        private PriceVersionRepositoryInterface $versionRepository,
        private ProductRepositoryInterface $productRepository,
        private CustomerRepositoryInterface $customerRepository,
        private PricingRuleRepositoryInterface $ruleRepository,
        private MessageBusInterface $messageBus,
        private EntityManagerInterface $em,
    ) {
    }

    public function calculate(CalculatePriceRequest $request): PriceResponse
    {
        $productId = Uuid::fromString($request->productId);
        $customerId = $request->customerId ? Uuid::fromString($request->customerId) : null;
        $validFrom = $this->parseDate($request->validFrom, 'valid_from', true);
        $validTo = $this->parseDateOptional($request->validTo, 'valid_to');

        if (null !== $validTo && $validTo < $validFrom) {
            throw new DomainException('valid_to must be after valid_from');
        }

        $product = $this->productRepository->findById($productId);
        if (null === $product) {
            throw EntityNotFoundException::forEntity('Product', $request->productId);
        }

        if (null !== $customerId) {
            $customer = $this->customerRepository->findById($customerId);
            if (null === $customer) {
                throw EntityNotFoundException::forEntity('Customer', $request->customerId);
            }
        }

        $rules = $this->ruleRepository->findActiveByProductAndCustomer($productId, $customerId, $validFrom);

        usort($rules, fn ($a, $b) => $a->getPriority() <=> $b->getPriority());
        $messages = [];
        $connection = $this->em->getConnection();
        $connection->beginTransaction();

        try {
            $existingPrice = $this->priceRepository->findActiveByProductAndCustomerForUpdate($productId, $customerId);
            $previousVersion = $existingPrice?->getVersion() ?? 0;

            $result = $this->calculator->calculate(
                $productId,
                $customerId,
                $product->getBasePrice(),
                $rules,
                $validFrom,
                $validTo,
                $request->customerTier,
                $request->quantity,
                $previousVersion,
            );

            $price = $result->price;
            $appliedRules = $result->appliedRules;

            $overlapping = $this->priceRepository->findOverlapping($productId, $customerId, $validFrom, $validTo);
            $overlapping = array_filter(
                $overlapping,
                fn (Price $p) => null === $existingPrice || !$p->getId()->equals($existingPrice->getId())
            );

            if (count($overlapping) > 0) {
                throw new ConflictException('Overlapping active price exists for the given date range');
            }

            if (null !== $existingPrice) {
                $now = new \DateTimeImmutable();
                if ($validFrom <= $now || $validFrom <= $existingPrice->getValidFrom()) {
                    $existingPrice->expire();
                } else {
                    $existingPrice->scheduleExpiry($validFrom);
                }
                $this->priceRepository->save($existingPrice, false);
            }

            $price->publish();
            $this->priceRepository->save($price, false);

            $version = new PriceVersion(
                $price->getId(),
                $price->getVersion(),
                $price->getFinalAmount(),
                $validFrom,
                $validTo,
                'Price calculated',
            );
            $this->versionRepository->save($version, false);

            $this->em->flush();
            $connection->commit();

            $messages[] = new PriceCalculated(
                priceId: $price->getId()->value,
                productId: $price->getProductId()->value,
                customerId: $price->getCustomerId()?->value,
                baseAmount: $price->getBaseAmount()->amount,
                finalAmount: $price->getFinalAmount()->amount,
                currency: $price->getCurrency(),
                appliedRules: $appliedRules,
                calculatedAt: new \DateTimeImmutable(),
            );

            $messages[] = new PriceVersionPublished(
                priceId: $price->getId()->value,
                productId: $price->getProductId()->value,
                customerId: $price->getCustomerId()?->value,
                version: $price->getVersion(),
                amount: $price->getFinalAmount()->amount,
                currency: $price->getCurrency(),
                validFrom: $validFrom,
                validTo: $validTo,
                publishedAt: new \DateTimeImmutable(),
            );

            $response = new PriceResponse(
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
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }

        foreach ($messages as $message) {
            $this->messageBus->dispatch($message);
        }

        return $response;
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
        if (null === $price) {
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

        return array_map(fn (Price $price) => new PriceResponse(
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

    private function parseDate(?string $value, string $field, bool $defaultNow): \DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            if ($defaultNow) {
                return new \DateTimeImmutable();
            }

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
