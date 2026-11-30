<?php

declare(strict_types=1);

namespace App\Audit\Domain\Entity;

enum AuditAction: string
{
    case CREATED = 'created';
    case UPDATED = 'updated';
    case DELETED = 'deleted';
    case PRICE_CALCULATED = 'price_calculated';
    case PRICE_PUBLISHED = 'price_published';
    case RULE_APPLIED = 'rule_applied';
}
