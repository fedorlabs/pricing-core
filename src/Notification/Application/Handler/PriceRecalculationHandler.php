<?php

declare(strict_types=1);

namespace App\Notification\Application\Handler;

use App\Notification\Message\PriceRecalculationRequested;
use App\Pricing\Application\Service\PricingService;
use App\Shared\Domain\ValueObject\Uuid;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class PriceRecalculationHandler
{
    public function __construct(
        private PricingService $pricingService,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(PriceRecalculationRequested $message): void
    {
        $this->logger->info('Processing price recalculation', [
            'product_id' => $message->productId,
            'customer_id' => $message->customerId,
            'reason' => $message->reason,
        ]);

        try {
            $this->pricingService->recalculate(
                Uuid::fromString($message->productId),
                $message->customerId ? Uuid::fromString($message->customerId) : null,
            );

            $this->logger->info('Price recalculation completed', [
                'product_id' => $message->productId,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Price recalculation failed', [
                'product_id' => $message->productId,
                'customer_id' => $message->customerId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
