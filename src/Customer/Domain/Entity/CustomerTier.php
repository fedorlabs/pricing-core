<?php

declare(strict_types=1);

namespace App\Customer\Domain\Entity;

enum CustomerTier: string
{
    case STANDARD = 'standard';
    case SILVER = 'silver';
    case GOLD = 'gold';
    case PLATINUM = 'platinum';
}
