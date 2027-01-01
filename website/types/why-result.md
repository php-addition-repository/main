# Why use Result?

An [`Optional`](./optional) says that there is no value, but not why. An exception says why, but the signature of a method
does not show it, and a caller that forgets to catch it notices only when it happens. A `Result` returns the reason as a
normal value.

`Result` is not in version 0.1.0 of `par/types`; it comes with the next release.

## The signature shows what can go wrong

<<< @/examples/types/why-result.php#repository

`Result<User, UserNotFound>` tells the caller both what to expect and what can fail. You cannot reach the user without
dealing with the failure, because PHPStan reports a call to `result()` without a check.

## Every step can fail, and you handle it once

`flatMap()` adds a next step. When a step fails, the following steps are skipped and the error arrives at the end:

<<< @/examples/types/why-result.php#steps

PHPStan keeps track of all possible errors. If you add a step that fails in a new way, it reports that `match()` does not
handle that error yet.

## The caller decides whether to throw

Nothing is thrown by itself. A caller that cannot continue asks for the exception:

<<< @/examples/types/why-result.php#throw

## Which one to choose

| Situation | Use |
|---|---|
| A value may be absent, and the reason is obvious | [`Optional`](./optional) |
| Something can fail, and the caller should respond to the reason | [`Result`](./result) |
| A mistake in the code, or a problem that the caller cannot solve | an exception |

You can switch between them: `Optional::toResult()` adds a reason, and `Result::toOptional()` drops it.

Continue with [all methods of `Result`](./result).
