# Steps and results {since=unreleased}

The methods of `Stream`, by kind. New to streams? Start with [How streams work](./how-streams-work).

## Creating a stream {since=unreleased}

<<< @/examples/stream/methods.php#create

| Method | Creates a stream with |
|---|---|
| `of(...$elements)` | the given elements |
| `from($elements)` | the elements of any iterable. Its keys are not used |
| `empty()` | no elements |
| `iterate($seed, $next)` | the seed, `$next($seed)`, `$next` of that result, and so on without an end |
| `generate($supplier)` | a new result of the supplier every time, without an end |
| `concat(...$streams)` | the elements of each stream in turn |

## Choosing elements {since=unreleased}

<<< @/examples/stream/methods.php#choose

| Step | Keeps |
|---|---|
| `filter($predicate)` | the elements for which the predicate returns `true` |
| `limit($maximum)` | at most that many elements from the start |
| `skip($number)` | the elements after that many |
| `takeWhile($predicate)` | the elements before the first one that does not match |
| `dropWhile($predicate)` | the first element that does not match, and everything after it |
| `distinct()` | the first of all equal elements |

`limit()` and `skip()` throw an `InvalidArgumentException` for a negative number.

`distinct()` compares with [`Values::equals()`](/comparison/values), so `1` and `'1'` are different. An `Equable` object must
also be [`Hashable`](/comparison/hashing), otherwise you get an `UnhashableException` with the result.

## Changing elements {since=unreleased}

<<< @/examples/stream/methods.php#change

| Step | Effect |
|---|---|
| `map($mapper)` | replaces each element with the result of the mapper |
| `flatMap($mapper)` | replaces each element with all elements of the iterable that the mapper returns |
| `peek($action)` | calls the action with each element and keeps the element, for example to log it |

## Sorting {since=unreleased}

<<< @/examples/stream/methods.php#sort

`sorted()` takes a [`Comparator`](/comparison/sorting). Elements with the same position keep their order.

## Getting the elements {since=unreleased}

<<< @/examples/stream/methods.php#elements

A `foreach` loop can stop with `break`. The keys of the loop and of `toArray()` start at 0.

## Finding one element {since=unreleased}

<<< @/examples/stream/methods.php#find

| Method | Returns |
|---|---|
| `findFirst()` | the first element |
| `min($comparator)` | the element that comes first according to the comparator |
| `max($comparator)` | the element that comes last according to the comparator |

All three return an [`Optional`](/types/optional). It is empty when there are no elements, and also when the element that is
found is `null`. When several elements have the same position, `min()` and `max()` return the first of them.

## Checking elements {since=unreleased}

<<< @/examples/stream/methods.php#check

| Method | Returns whether | Without elements |
|---|---|---|
| `anyMatch($predicate)` | at least one element matches | `false` |
| `allMatch($predicate)` | every element matches | `true` |
| `noneMatch($predicate)` | no element matches | `true` |

They stop reading as soon as the answer is known.

## Combining elements {since=unreleased}

<<< @/examples/stream/methods.php#combine

`reduce()` calls the callback for every element, with the result so far and the element. It starts with the initial value,
which is also the result when there are no elements. `count()` goes over all elements to count them.
