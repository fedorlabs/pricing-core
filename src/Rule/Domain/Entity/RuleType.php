<?php

declare(strict_types=1);

namespace App\Rule\Domain\Entity;

enum RuleType: string
{
    case DISCOUNT = 'discount';
    case SURCHARGE = 'surcharge';
    case OVERRIDE = 'override';
}
