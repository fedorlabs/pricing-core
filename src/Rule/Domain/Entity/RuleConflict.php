<?php

declare(strict_types=1);

namespace App\Rule\Domain\Entity;

use App\Shared\Domain\ValueObject\Uuid;

final readonly class RuleConflict
{
    public function __construct(
        public Uuid $ruleAId,
        public Uuid $ruleBId,
        public string $reason,
    ) {
    }
}
