<?php

declare(strict_types=1);

namespace Par\Comparison\Tests\Types;

use Par\Comparison\Comparator;
use Par\Comparison\Comparators;

use function PHPStan\Testing\assertType;

final readonly class Employee
{
    public function __construct(public string $name, public int $age, public ?string $nickname)
    {
    }
}

/**
 * @param Comparator<Employee> $comparator
 */
function acceptsEmployeeComparator(Comparator $comparator): void
{
}

/**
 * Never executed: PHPStan checks these assertions during `composer analyse`.
 *
 * @param list<Employee> $employees
 * @param Comparator<object> $objects
 */
function comparatorTypes(array $employees, Employee $employee, Comparator $objects): void
{
    assertType('Par\Comparison\Comparator<int>', Comparators::integers());
    assertType('Par\Comparison\Comparator<int>', Comparators::integers()->reversed());
    assertType('Par\Comparison\Comparator<mixed>', Comparators::values());

    $byName = Comparators::strings()->using(fn (Employee $employee): string => $employee->name);
    $byAge = Comparators::integers()->using(fn (Employee $employee): int => $employee->age);
    $byValue = Comparators::values()->using(fn (Employee $employee): int => $employee->age);
    $byCallback = Comparators::with(fn (Employee $a, Employee $b): int => $a->age - $b->age);

    assertType('Par\Comparison\Comparator<Par\Comparison\Tests\Types\Employee>', $byName);
    assertType('Par\Comparison\Comparator<Par\Comparison\Tests\Types\Employee>', $byValue);
    assertType('Par\Comparison\Comparator<Par\Comparison\Tests\Types\Employee>', $byCallback);
    assertType('Par\Comparison\Comparator<Par\Comparison\Tests\Types\Employee>', $byName->then($byAge));
    assertType('Par\Comparison\Comparator<Par\Comparison\Tests\Types\Employee>', $byName->then($byAge)->reversed());

    $nullsLast = Comparators::nullsLast(Comparators::strings());
    $byNickname = $nullsLast->using(fn (Employee $employee): ?string => $employee->nickname);

    assertType('Par\Comparison\Comparator<string|Stringable|null>', $nullsLast);
    assertType('Par\Comparison\Comparator<Par\Comparison\Tests\Types\Employee>', $byNickname);
    assertType('Par\Comparison\Comparator<int|null>', Comparators::nullsFirst(Comparators::integers()));

    // A comparator for a wider type also compares employees.
    acceptsEmployeeComparator($objects);
    acceptsEmployeeComparator($byName->then($objects));
    acceptsEmployeeComparator($objects->then($byName));
    acceptsEmployeeComparator($byName->then(Comparators::values()));

    usort($employees, $byName);
    assertType('list<Par\Comparison\Tests\Types\Employee>', $employees);
    assertType('bool', Comparators::comesBefore($employee, $employee, $byName));
}
