# Ordering {since=0.1.0}

Implement `Comparable` to let objects determine their own order.

## Implementing Comparable {since=0.1.0}

<<< @/examples/comparison/ordering.php#implement

The parameter type must be `Comparable`, not the name of your own class. PHP does not allow an implementation to accept
less than the interface does. Check inside the method whether you support the value.

## Comparing {since=0.1.0}

<<< @/examples/comparison/ordering.php#compare

PHP rejects `null` and values that do not implement `Comparable` with a `TypeError`, before your method runs.

## The Order enum {since=0.1.0}

| Case | Backing value | Meaning of `$a->compare($b)` |
|---|---|---|
| `Order::Lesser` | `-1` | `$a` comes before `$b` |
| `Order::Equal` | `0` | `$a` and `$b` have the same position |
| `Order::Greater` | `1` | `$a` comes after `$b` |

The backing values are the ones that PHP's sort functions expect, so you can sort with `->value`:

<<< @/examples/comparison/ordering.php#sort

A [`Comparator`](./sorting) does this for you, and can also sort by something else than the order of the object itself.

### Inverting an order {since=unreleased}

`Order::invert()` swaps `Lesser` and `Greater`, and leaves `Equal` as it is:

<<< @/examples/comparison/ordering.php#invert

## Unsupported values {since=0.1.0}

Throw an `IncomparableException` when your class cannot be compared with the other object:

<<< @/examples/comparison/ordering.php#incomparable

`IncomparableException::fromValues()` creates the message from the types of both values. It accepts extra text as an
optional third argument. The exception extends PHP's `InvalidArgumentException`.
