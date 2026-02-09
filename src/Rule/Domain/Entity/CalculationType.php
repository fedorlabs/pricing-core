<?php

declare(strict_types=1);

namespace App\Rule\Domain\Entity;

enum CalculationType: string
{
    case PERCENTAGE = 'percentage';
    case FIXED_AMOUNT = 'fixed_amount';
}
