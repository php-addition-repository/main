# Why use Optional?

A method that returns `?User` leaves the same work to every caller: check for `null` before doing anything else. With an
`Optional`, you describe what should happen to the value, and the check is done for you.

The examples use this repository, which offers both styles:

<<< @/examples/types/why-optional.php#repository

## Fewer null checks

Suppose you greet active users by their nickname, and everybody else as a guest. With `null`, every step that may have no
result needs its own check:

<<< @/examples/types/why-optional.php#without

With `Optional`, the steps remain and the checks disappear. The fallback is in one place:

<<< @/examples/types/why-optional.php#with

Both functions return the same. A missing user, an inactive user and a user without a nickname all end up at `orElse()`:

<<< @/examples/types/why-optional.php#result

## The caller decides what absence means

One `find()` method is enough. You do not need a second method that throws, because each caller chooses what to do when
there is no user:

<<< @/examples/types/why-optional.php#caller

`find()` sets the exception with [`withDefaultException()`](./optional#choosing-the-exception), so a caller that cannot
continue only needs `get()`. That method is not in version 0.1.0; it comes with the next release.

## Absence is hard to overlook

The return type `Optional<User>` shows that there may be no user, and you cannot reach the user without going through the
optional. If you call `get()` on an empty optional anyway, it fails right there with a clear exception. A forgotten `null`
can travel further through your code before it causes an error.

## When null is fine

PHP's own operators are shorter when you only read a property or need a default:

```php
$nickname = $user?->nickname ?? 'guest';
```

`Optional` pays off when you filter, call functions with the value, or return the result for others to handle.

Continue with [all methods of `Optional`](./optional).
