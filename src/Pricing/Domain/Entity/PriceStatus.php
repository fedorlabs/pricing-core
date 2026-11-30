<?php

declare(strict_types=1);

namespace App\Pricing\Domain\Entity;

enum PriceStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case EXPIRED = 'expired';
}
