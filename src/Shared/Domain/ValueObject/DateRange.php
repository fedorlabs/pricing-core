<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

final readonly class DateRange
{
    public function __construct(
        public \DateTimeImmutable $from,
        public ?\DateTimeImmutable $to = null,
    ) {
        if ($to !== null && $to < $from) {
            throw new \InvalidArgumentException('End date must be after start date');
        }
    }

    public function contains(\DateTimeImmutable $date): bool
    {
        if ($date < $this->from) {
            return false;
        }

        if ($this->to !== null && $date > $this->to) {
            return false;
        }

        return true;
    }

    public function overlaps(self $other): bool
    {
        if ($this->to !== null && $this->to < $other->from) {
            return false;
        }

        if ($other->to !== null && $other->to < $this->from) {
            return false;
        }

        return true;
    }

    public function isActive(?\DateTimeImmutable $at = null): bool
    {
        return $this->contains($at ?? new \DateTimeImmutable());
    }
}
