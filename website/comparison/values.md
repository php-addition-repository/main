# Comparing mixed values {since=0.1.0}

`Values` determines whether two values of any type are equal, without type coercion.

## Comparing two values {since=0.1.0}

<<< @/examples/comparison/values.php#equals

`Values::equals()` follows these rules:

| Values | Equal when |
|---|---|
| Scalars, arrays and `null` | they are identical (`===`) |
| Two [`Equable`](./equality) objects | `equals()` of the first object returns `true` |
| An `Equable` object and any other value | never |
| Two date-times | their class, timezone and moment in time are the same |
| Other objects | they are the same instance |

## Comparing with several values {since=0.1.0}

<<< @/examples/comparison/values.php#several

| Method | Returns `true` when the value equals | Without other values |
|---|---|---|
| `equalsAnyOf($value, ...$others)` | at least one argument | `false` |
| `equalsNoneOf($value, ...$others)` | none of the arguments | `true` |
| `equalsAnyIn($value, $iterable)` | at least one item | `false` |
| `equalsNoneIn($value, $iterable)` | none of the items | `true` |

The `In` methods accept any iterable and stop at the first match. A generator is then only partly consumed.

## Date-times {since=0.1.0}

<<< @/examples/comparison/values.php#dates

The same moment in two timezones is not equal, unlike with PHP's `==`. Microseconds count as well. When a local time
occurs twice because daylight saving time ends, the two occurrences are not equal.

## Static analysis {since=0.1.0}

PHPStan narrows the type of the first value after a match. Inside `if (Values::equals($value, $string))`, `$value` is a
`string`. When the other value is `Equable`, `$value` gets the type declared with
[`@implements Equable<...>`](./equality#static-analysis). Any other object only narrows to `object`.
