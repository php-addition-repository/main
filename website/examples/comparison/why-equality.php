<?php

declare(strict_types=1);

namespace Examples\WhyEquality;

use Par\Comparison\Equable;
use Par\Comparison\Values;

// #region problem
final readonly class ProductCode
{
    public function __construct(public string $value)
    {
    }
}

// The same code, but two instances.
var_dump(new ProductCode('A1') === new ProductCode('A1'));  // => bool(false)

// Different codes, but PHP reads both as the number 100.
var_dump(new ProductCode('1e2') == new ProductCode('100'));  // => bool(true)
// #endregion problem

// #region solution
/**
 * @implements Equable<EmailAddress>
 */
final readonly class EmailAddress implements Equable
{
    public function __construct(public string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self
            && strtolower($this->value) === strtolower($other->value);
    }
}

$address = new EmailAddress('ada@example.com');

var_dump($address->equals(new EmailAddress('Ada@Example.com')));  // => bool(true)
var_dump($address->equals(new EmailAddress('bob@example.com')));  // => bool(false)
// #endregion solution

// #region list
$subscribers = [new EmailAddress('ada@example.com'), new EmailAddress('bob@example.com')];
$visitor = new EmailAddress('Ada@example.com');

var_dump(in_array($visitor, $subscribers, true));       // => bool(false)
var_dump(Values::equalsAnyIn($visitor, $subscribers));  // => bool(true)
// #endregion list

// #region change
/**
 * @param EmailAddress|string|null $old
 * @param EmailAddress|string|null $new
 */
function hasChanged(mixed $old, mixed $new): bool
{
    return !Values::equals($old, $new);
}

var_dump(hasChanged($address, new EmailAddress('ada@example.com')));  // => bool(false)
var_dump(hasChanged(null, $address));                                 // => bool(true)
var_dump(hasChanged('draft', 'published'));                           // => bool(true)
// #endregion change
