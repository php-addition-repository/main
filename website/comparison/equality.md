# Equality {since=0.1.0}

Implement `Equable` to let objects define when they are equal.

## Implementing Equable {since=0.1.0}

<<< @/examples/comparison/equality.php#implement

<<< @/examples/comparison/equality.php#compare

- The parameter type must be `?Equable`, not the name of your own class.
- `null` is allowed, so your implementation has to handle it. `instanceof` already does.
- PHP rejects other values that do not implement `Equable` with a `TypeError`.

::: warning Keep equality symmetric
If `$a->equals($b)` is true, `$b->equals($a)` must be true as well. Otherwise the result depends on which object you ask.
:::

## Static analysis {since=0.1.0}

`@implements Equable<UserId>` is optional. It tells PHPStan which values this class can be equal to. After
`$id->equals($other)` returns `true`, PHPStan then knows that `$other` is a `UserId`.

When different classes can be equal to each other, name the interface they share. Without the declaration, PHPStan only
knows that the value is `Equable`.

To compare values that are not all `Equable`, use [`Values`](./values).
