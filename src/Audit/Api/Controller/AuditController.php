<?php

declare(strict_types=1);

namespace App\Audit\Api\Controller;

use App\Audit\Domain\Repository\AuditEntryRepositoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final readonly class AuditController
{
    public function __construct(
        private AuditEntryRepositoryInterface $auditRepository,
    ) {
    }

    #[Route('/audit/{entityType}/{entityId}', methods: ['GET'])]
    public function getEntityAudit(string $entityType, string $entityId, Request $request): JsonResponse
    {
        $limit = (int) $request->query->get('limit', '50');
        $entries = $this->auditRepository->findByEntity($entityType, $entityId, $limit);

        return new JsonResponse([
            'items' => array_map(fn ($entry) => [
                'id' => $entry->getId()->value,
                'entity_type' => $entry->getEntityType(),
                'entity_id' => $entry->getEntityId(),
                'action' => $entry->getAction()->value,
                'changes' => $entry->getChanges(),
                'performed_by' => $entry->getPerformedBy(),
                'reason' => $entry->getReason(),
                'created_at' => $entry->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ], $entries),
            'total' => count($entries),
        ]);
    }
}
