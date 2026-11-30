<?php

declare(strict_types=1);

namespace App\Audit\Domain\Entity;

use App\Shared\Domain\ValueObject\Uuid;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'audit_entries')]
#[ORM\Index(columns: ['entity_type', 'entity_id'], name: 'idx_audit_entity')]
#[ORM\Index(columns: ['performed_by'], name: 'idx_audit_performer')]
#[ORM\Index(columns: ['created_at'], name: 'idx_audit_created_at')]
class AuditEntry
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 100)]
    private string $entityType;

    #[ORM\Column(type: 'string', length: 36)]
    private string $entityId;

    #[ORM\Column(type: 'string', length: 30)]
    private string $action;

    #[ORM\Column(type: 'json')]
    private array $changes;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $performedBy;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $reason;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $metadata;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    private function __construct(
        string $entityType,
        string $entityId,
        AuditAction $action,
        array $changes,
        ?string $performedBy = null,
        ?string $reason = null,
        ?array $metadata = null,
    ) {
        $this->id = Uuid::generate()->value;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->action = $action->value;
        $this->changes = $changes;
        $this->performedBy = $performedBy;
        $this->reason = $reason;
        $this->metadata = $metadata;
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function record(
        string $entityType,
        string $entityId,
        AuditAction $action,
        array $changes,
        ?string $performedBy = null,
        ?string $reason = null,
        ?array $metadata = null,
    ): self {
        return new self($entityType, $entityId, $action, $changes, $performedBy, $reason, $metadata);
    }

    public function getId(): Uuid
    {
        return Uuid::fromString($this->id);
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): string
    {
        return $this->entityId;
    }

    public function getAction(): AuditAction
    {
        return AuditAction::from($this->action);
    }

    public function getChanges(): array
    {
        return $this->changes;
    }

    public function getPerformedBy(): ?string
    {
        return $this->performedBy;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
