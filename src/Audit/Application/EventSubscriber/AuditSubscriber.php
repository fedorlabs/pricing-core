<?php

declare(strict_types=1);

namespace App\Audit\Application\EventSubscriber;

use App\Audit\Domain\Entity\AuditAction;
use App\Audit\Domain\Entity\AuditEntry;
use App\Audit\Domain\Repository\AuditEntryRepositoryInterface;
use App\Pricing\Domain\Event\PriceCalculated;
use App\Pricing\Domain\Event\PriceVersionPublished;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

final readonly class AuditSubscriber
{
    public function __construct(
        private AuditEntryRepositoryInterface $auditRepository,
    ) {
    }

    #[AsMessageHandler]
    public function onPriceCalculated(PriceCalculated $event): void
    {
        $entry = AuditEntry::record(
            entityType: 'price',
            entityId: $event->priceId,
            action: AuditAction::PRICE_CALCULATED,
            changes: [
                'product_id' => $event->productId,
                'customer_id' => $event->customerId,
                'base_amount' => $event->baseAmount,
                'final_amount' => $event->finalAmount,
                'currency' => $event->currency,
                'applied_rules' => $event->appliedRules,
            ],
            metadata: ['calculated_at' => $event->calculatedAt->format(\DateTimeInterface::ATOM)],
        );

        $this->auditRepository->save($entry);
    }

    #[AsMessageHandler]
    public function onPriceVersionPublished(PriceVersionPublished $event): void
    {
        $entry = AuditEntry::record(
            entityType: 'price',
            entityId: $event->priceId,
            action: AuditAction::PRICE_PUBLISHED,
            changes: [
                'version' => $event->version,
                'amount' => $event->amount,
                'currency' => $event->currency,
                'valid_from' => $event->validFrom->format(\DateTimeInterface::ATOM),
                'valid_to' => $event->validTo?->format(\DateTimeInterface::ATOM),
            ],
            metadata: ['published_at' => $event->publishedAt->format(\DateTimeInterface::ATOM)],
        );

        $this->auditRepository->save($entry);
    }
}
