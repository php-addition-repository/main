# Sorting {since=unreleased}

A `Comparator` describes how to order two values, separate from the values themselves. Pass it to `usort()`, and reuse or
combine it instead of writing a new callback for every sort:

<<< @/examples/comparison/sorting.php#usort

## Comparable or Comparator? {since=unreleased}

| Use | When |
|---|---|
| [`Comparable`](./ordering) | the objects have one obvious order, such as versions |
| `Comparator` | the same objects are sorted in several ways, such as members by name or by age |
| `Comparator` | you cannot change the class, or the values are not objects |

They work together: `Comparators::values()` uses the order of `Comparable` objects.

## Combining comparators {since=unreleased}

<<< @/examples/comparison/sorting.php#combine

| Method | Returns a comparator that |
|---|---|
| `reversed()` | uses the reverse order |
| `then($next)` | uses the next comparator when two values have the same position |
| `using($extractor)` | compares a value that the closure takes from each item |

A comparator never changes: these methods return a new one. `reversed()` applies to everything before it, so
`$byAge->then($byName)->reversed()` also reverses the names.

## Creating a comparator {since=unreleased}

| Method | Compares |
|---|---|
| `Comparators::integers()` | integers |
| `Comparators::floats()` | floats, except `NAN` |
| `Comparators::strings()` | strings and `Stringable` objects as text. Uppercase letters come first, and `'10'` comes before `'9'` |
| `Comparators::naturalOrder()` | the same, but with numbers in the order that people expect, and without looking at case |
| `Comparators::naturalCaseSensitiveOrder()` | the same as `naturalOrder()`, but uppercase letters come first |
| `Comparators::values()` | two `Comparable` objects, two numbers, two strings, or two date-times |
| `Comparators::with($callback)` | anything, with your own closure |

<<< @/examples/comparison/sorting.php#text

### Your own order {since=unreleased}

The closure returns an `Order`, or an integer like the callback of `usort()`:

<<< @/examples/comparison/sorting.php#with

## Values that may be null {since=unreleased}

Without more information, a comparator does not know where `null` belongs, and throws an
[`IncomparableException`](#values-that-cannot-be-compared). Wrap it in `nullsFirst()` or `nullsLast()` to choose:

<<< @/examples/comparison/sorting.php#nulls

Two nulls have the same position, and the wrapped comparator compares all other values. `reversed()` also moves the nulls
to the other side. To reverse only the other values, reverse the wrapped comparator:

<<< @/examples/comparison/sorting.php#nulls-reversed

## Which value comes first? {since=unreleased}

<<< @/examples/comparison/sorting.php#position

`comesBefore()`, `comesBeforeOrEquals()`, `comesAfter()` and `comesAfterOrEquals()` use `Comparators::values()`, unless you
pass another comparator.

::: warning The same position is not the same value
Two members of the same age have the same position when you sort by age, but they are not equal. Use
[`Values::equals()`](./values) to determine equality.
:::

## Values that cannot be compared {since=unreleased}

Comparators do not convert values. They throw an `IncomparableException` for a type that they do not support, and for
mixed types:

<<< @/examples/comparison/sorting.php#incomparable

`values()` does accept an integer with a float. For `null`, use [`nullsFirst()` or `nullsLast()`](#values-that-may-be-null).

## Static analysis {since=unreleased}

PHPStan knows which values a comparator accepts. After `using(fn (Member $member): string => $member->name)` it is a
`Comparator<Member>`, and PHPStan reports an extractor that returns a type that the comparator cannot compare.
