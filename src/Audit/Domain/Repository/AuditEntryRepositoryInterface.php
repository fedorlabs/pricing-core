<?php

declare(strict_types=1);

namespace App\Audit\Domain\Repository;

use App\Audit\Domain\Entity\AuditEntry;

interface AuditEntryRepositoryInterface
{
    public function save(AuditEntry $entry): void;

    public function findByEntity(string $entityType, string $entityId, int $limit = 50): array;

    public function findRecent(int $limit = 50): array;
}
