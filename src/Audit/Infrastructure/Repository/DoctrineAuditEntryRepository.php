<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Repository;

use App\Audit\Domain\Entity\AuditEntry;
use App\Audit\Domain\Repository\AuditEntryRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineAuditEntryRepository implements AuditEntryRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function save(AuditEntry $entry): void
    {
        $this->em->persist($entry);
        $this->em->flush();
    }

    public function findByEntity(string $entityType, string $entityId, int $limit = 50): array
    {
        return $this->em->getRepository(AuditEntry::class)
            ->findBy(
                ['entityType' => $entityType, 'entityId' => $entityId],
                ['createdAt' => 'DESC'],
                $limit,
            );
    }

    public function findRecent(int $limit = 50): array
    {
        return $this->em->getRepository(AuditEntry::class)
            ->findBy([], ['createdAt' => 'DESC'], $limit);
    }
}
