<?php

declare(strict_types=1);

// #region implement
use Par\Comparison\Equable;

/**
 * @implements Equable<UserId>
 */
final readonly class UserId implements Equable
{
    public function __construct(private string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}
// #endregion implement

// #region compare
$id = new UserId('a');

var_dump($id->equals(new UserId('a')));  // => bool(true)
var_dump($id->equals(new UserId('b')));  // => bool(false)
var_dump($id->equals(null));             // => bool(false)
// #endregion compare
