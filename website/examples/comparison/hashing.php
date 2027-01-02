<?php

declare(strict_types=1);

// #region implement
use Par\Comparison\Equable;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Hashable;
use Par\Comparison\Values;

/**
 * @implements Hashable<Username>
 */
final readonly class Username implements Hashable
{
    public function __construct(private string $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && strtolower($this->value) === strtolower($other->value);
    }

    public function hash(): string
    {
        return strtolower($this->value);
    }
}
// #endregion implement

// #region use
$username = new Username('ada');

var_dump($username->hash() === (new Username('Ada'))->hash());  // => bool(true)
var_dump($username->hash() === (new Username('bob'))->hash());  // => bool(false)
// #endregion use

// #region combine
/**
 * @implements Hashable<Account>
 */
final readonly class Account implements Hashable
{
    public function __construct(private string $domain, private Username $username)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self
            && $this->domain === $other->domain
            && $this->username->equals($other->username);
    }

    public function hash(): int|string
    {
        return Values::hash([$this->domain, $this->username]);
    }
}

$account = new Account('example.com', $username);

var_dump($account->hash() === (new Account('example.com', new Username('Ada')))->hash());  // => bool(true)
// #endregion combine

// #region unhashable
final readonly class OrderNumber implements Equable
{
    public function __construct(private int $value)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}

try {
    Values::hash(new OrderNumber(1));
} catch (UnhashableException $exception) {
    echo $exception->getMessage(), "\n";
    // => Unable to hash "OrderNumber": it defines its own equality, so it must implement "Par\Comparison\Hashable"
}
// #endregion unhashable
