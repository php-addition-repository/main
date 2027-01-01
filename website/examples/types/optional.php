<?php

declare(strict_types=1);

// #region introduction
use Par\Types\Exception\NoSuchElementException;
use Par\Types\Optional;

final readonly class User
{
    public function __construct(
        public string $name,
        public ?string $nickname = null,
        public bool $active = true,
    ) {
    }
}

/**
 * @return Optional<User>
 */
function findUser(string $email): Optional
{
    $users = [
        'ada@example.com' => new User('Ada', nickname: 'Countess'),
        'bob@example.com' => new User('Bob', active: false),
    ];

    return Optional::fromNullable($users[$email] ?? null);
}

$ada = findUser('ada@example.com');
$bob = findUser('bob@example.com');
$nobody = findUser('nobody@example.com');
// #endregion introduction

// #region create
var_dump(Optional::empty()->isPresent());             // => bool(false)
var_dump(Optional::fromNullable(null)->isPresent());  // => bool(false)
var_dump(Optional::fromNullable('')->isPresent());    // => bool(true)
var_dump(Optional::fromCurrent(['a', 'b'])->get());   // => string(1) "a"
var_dump(Optional::fromCurrent([])->isPresent());     // => bool(false)
// #endregion create

// #region read
var_dump($ada->isPresent());   // => bool(true)
var_dump($nobody->isEmpty());  // => bool(true)
var_dump($ada->get()->name);   // => string(3) "Ada"

try {
    $nobody->get();
} catch (NoSuchElementException $exception) {
    var_dump($exception->getMessage());  // => string(44) "Unable to get a value from an empty optional"
}
// #endregion read

// #region default-exception
final class UserNotFound extends DomainException
{
}

/**
 * @return Optional<User>
 */
function findUserWithException(string $email): Optional
{
    return findUser($email)->withDefaultException(fn () => new UserNotFound("No user with email {$email}"));
}

try {
    findUserWithException('eve@example.com')->get();
} catch (UserNotFound $exception) {
    var_dump($exception->getMessage());  // => string(34) "No user with email eve@example.com"
}
// #endregion default-exception

// #region transform
$nickname = fn (User $user): ?string => $user->nickname;
$isActive = fn (User $user): bool => $user->active;

var_dump($ada->filter($isActive)->map($nickname)->get());  // => string(8) "Countess"
var_dump($bob->filter($isActive)->isEmpty());              // => bool(true)
var_dump($bob->map($nickname)->isEmpty());                 // => bool(true)
// #endregion transform

// #region transform-exception
final class NicknameNotFound extends DomainException
{
}

$eve = findUserWithException('eve@example.com');
$bob = findUserWithException('bob@example.com');

try {
    $eve->map($nickname, exceptionSupplier: true)->get();
} catch (UserNotFound $exception) {
    var_dump($exception->getMessage());  // => string(34) "No user with email eve@example.com"
}

try {
    $bob->map($nickname, exceptionSupplier: fn () => new NicknameNotFound('No nickname'))->get();
} catch (NicknameNotFound $exception) {
    var_dump($exception->getMessage());  // => string(11) "No nickname"
}
// #endregion transform-exception

// #region callback
$ada->ifPresent(function (User $user): void {
    var_dump("Welcome, {$user->name}");  // => string(12) "Welcome, Ada"
});

$nobody->ifPresentOrElse(
    fn (User $user) => var_dump("Welcome, {$user->name}"),
    fn () => var_dump('User not found'),  // => string(14) "User not found"
);
// #endregion callback

// #region fallback
$name = $nobody->map(fn (User $user): string => $user->name);

var_dump($name->orElse('Anonymous'));                              // => string(9) "Anonymous"
var_dump($name->orElseGet(fn (): string => strtoupper('guest')));  // => string(5) "GUEST"

try {
    $name->orElseThrow(fn () => new DomainException('Unknown user'));
} catch (DomainException $exception) {
    var_dump($exception->getMessage());  // => string(12) "Unknown user"
}
// #endregion fallback

// #region equality
$one = Optional::fromNullable(1);

var_dump($one->equals(Optional::fromNullable(1)));    // => bool(true)
var_dump($one->equals(Optional::fromNullable('1')));  // => bool(false)
var_dump($nobody->equals(Optional::empty()));         // => bool(true)
var_dump($nobody->equals(null));                      // => bool(false)
// #endregion equality

// #region serialization
$stored = serialize(Optional::fromNullable('Ada')->orElse(null));
$restored = Optional::fromNullable(unserialize($stored));

var_dump($restored->get());  // => string(3) "Ada"

try {
    serialize($restored);
} catch (LogicException $exception) {
    var_dump($exception->getMessage());  // => string(61) "An optional cannot be serialized, serialize its value instead"
}
// #endregion serialization
