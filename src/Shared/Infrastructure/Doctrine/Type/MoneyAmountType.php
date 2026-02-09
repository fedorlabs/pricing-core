<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\IntegerType;

final class MoneyAmountType extends IntegerType
{
    public const string NAME = 'money_amount';

    public function getName(): string
    {
        return self::NAME;
    }
}
