<?php

declare(strict_types=1);

// #region implement
use Par\Time\LocalDate;
use Psr\Clock\ClockInterface;

final readonly class Invoices
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function isOverdue(LocalDate $dueDate): bool
    {
        return $dueDate->isBefore(LocalDate::now($this->clock));
    }
}
// #endregion implement

// #region test
use Symfony\Component\Clock\MockClock;

$clock = new MockClock('2027-01-31 12:00:00');
$invoices = new Invoices($clock);
$dueDate = LocalDate::of(2027, 1, 31);

var_dump($invoices->isOverdue($dueDate));  // => bool(false)

$clock->modify('+1 day');

var_dump($invoices->isOverdue($dueDate));  // => bool(true)
// #endregion test

// #region timezone
$clock = new MockClock('2027-01-31 23:30:00', 'UTC');

echo LocalDate::now($clock), "\n";                                    // => 2027-01-31
echo LocalDate::now($clock->withTimeZone('Europe/Amsterdam')), "\n";  // => 2027-02-01
// #endregion timezone
