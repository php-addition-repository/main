<?php

declare(strict_types=1);

namespace Examples\WhyResult;

// #region repository
use DomainException;
use Par\Types\Result;

final readonly class User
{
    public function __construct(
        public string $email,
        public bool $active = true,
    ) {
    }
}

final class UserNotFound extends DomainException
{
}

final class UserInactive extends DomainException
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

    /**
     * @return Result<User, UserNotFound>
     */
    public function find(string $email): Result
    {
        $user = $this->users[$email] ?? null;

        return $user === null
            ? Result::failure(new UserNotFound("No user with email {$email}"))
            : Result::success($user);
    }
}
// #endregion repository

$users = new Users([
    'ada@example.com' => new User('ada@example.com'),
    'bob@example.com' => new User('bob@example.com', active: false),
]);

// #region steps
/**
 * @return Result<User, UserInactive>
 */
function requireActive(User $user): Result
{
    return $user->active
        ? Result::success($user)
        : Result::failure(new UserInactive("{$user->email} is not active"));
}

function logIn(Users $users, string $email): string
{
    return $users->find($email)
        ->flatMap(requireActive(...))
        ->match(
            fn (User $user) => "Welcome, {$user->email}",
            fn (UserNotFound|UserInactive $error) => "Sorry: {$error->getMessage()}",
        );
}

var_dump(logIn($users, 'ada@example.com'));  // => string(24) "Welcome, ada@example.com"
var_dump(logIn($users, 'bob@example.com'));  // => string(36) "Sorry: bob@example.com is not active"
var_dump(logIn($users, 'eve@example.com'));  // => string(41) "Sorry: No user with email eve@example.com"
// #endregion steps

// #region throw
try {
    $users->find('eve@example.com')->orElseThrow(fn (UserNotFound $error) => $error);
} catch (UserNotFound $exception) {
    var_dump($exception->getMessage());  // => string(34) "No user with email eve@example.com"
}
// #endregion throw
