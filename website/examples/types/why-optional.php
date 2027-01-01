<?php

declare(strict_types=1);

namespace Examples\WhyOptional;

// #region repository
use DomainException;
use Par\Types\Optional;

final readonly class User
{
    public function __construct(
        public string $email,
        public bool $active = true,
        public ?string $nickname = null,
    ) {
    }
}

final class UserNotFound extends DomainException
{
}

final readonly class Users
{
    /**
     * @param array<string, User> $users
     */
    public function __construct(private array $users)
    {
    }

    public function findOrNull(string $email): ?User
    {
        return $this->users[$email] ?? null;
    }

    /**
     * @return Optional<User>
     */
    public function find(string $email): Optional
    {
        return Optional::fromNullable($this->users[$email] ?? null)
            ->withDefaultException(fn () => new UserNotFound("No user with email {$email}"));
    }
}
// #endregion repository

$users = new Users([
    'ada@example.com' => new User('ada@example.com', nickname: 'countess'),
    'bob@example.com' => new User('bob@example.com', active: false, nickname: 'bobby'),
    'cas@example.com' => new User('cas@example.com'),
]);

// #region without
function greetWithNullChecks(Users $users, string $email): string
{
    $user = $users->findOrNull($email);

    if ($user === null || !$user->active) {
        return 'Welcome, guest';
    }

    $nickname = $user->nickname;

    if ($nickname === null) {
        return 'Welcome, guest';
    }

    return 'Welcome, ' . ucfirst($nickname);
}
// #endregion without

// #region with
function greet(Users $users, string $email): string
{
    return $users->find($email)
        ->filter(fn (User $user): bool => $user->active)
        ->map(fn (User $user): ?string => $user->nickname)
        ->map(fn (string $nickname): string => 'Welcome, ' . ucfirst($nickname))
        ->orElse('Welcome, guest');
}
// #endregion with

// #region result
var_dump(greet($users, 'ada@example.com'));     // => string(17) "Welcome, Countess"
var_dump(greet($users, 'bob@example.com'));     // => string(14) "Welcome, guest"
var_dump(greet($users, 'cas@example.com'));     // => string(14) "Welcome, guest"
var_dump(greet($users, 'nobody@example.com'));  // => string(14) "Welcome, guest"
// #endregion result

foreach (['ada@example.com', 'bob@example.com', 'cas@example.com', 'nobody@example.com'] as $email) {
    if (greet($users, $email) !== greetWithNullChecks($users, $email)) {
        echo "The two versions differ for {$email}", PHP_EOL;
    }
}

// #region caller
// A page for visitors continues without a user.
$isKnown = $users->find('nobody@example.com')->isPresent();

var_dump($isKnown);  // => bool(false)

// An admin page cannot continue.
try {
    $users->find('nobody@example.com')->get();
} catch (UserNotFound $exception) {
    var_dump($exception->getMessage());  // => string(37) "No user with email nobody@example.com"
}
// #endregion caller
