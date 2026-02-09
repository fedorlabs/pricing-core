<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

class EntityNotFoundException extends DomainException
{
    public static function forEntity(string $entityClass, string $id): self
    {
        return new self(sprintf('%s with id "%s" not found', $entityClass, $id));
    }
}
