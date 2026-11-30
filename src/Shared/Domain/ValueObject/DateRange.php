<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

final readonly class DateRange
{
    public function __construct(
        public \DateTimeImmutable $from,
        public ?\DateTimeImmutable $to = null,
    ) {
        if (null !== $to && $to < $from) {
            throw new \InvalidArgumentException('End date must be after start date');
        }
    }

    public function contains(\DateTimeImmutable $date): bool
    {
        if ($date < $this->from) {
            return false;
        }

        if (null !== $this->to && $date > $this->to) {
            return false;
        }

        return true;
    }

    public function overlaps(self $other): bool
    {
        if (null !== $this->to && $this->to < $other->from) {
            return false;
        }

        if (null !== $other->to && $other->to < $this->from) {
            return false;
        }

        return true;
    }

    public function isActive(?\DateTimeImmutable $at = null): bool
    {
        return $this->contains($at ?? new \DateTimeImmutable());
    }
}
