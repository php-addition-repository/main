# Sequences {since=unreleased}

A sequence keeps its elements in order and gives each one an index, starting at 0. `ArrayList` can change, and
`ImmutableArrayList` cannot: see [Mutable or immutable?](./mutability)

## Creating a sequence {since=unreleased}

<<< @/examples/collections/sequences.php#create

`from()` accepts any iterable and does not use its keys. Both classes have the same two methods.

## Reading elements {since=unreleased}

<<< @/examples/collections/sequences.php#read

| Method | Returns |
|---|---|
| `get($index)` | the element, or throws an `IndexOutOfBoundsException` |
| `getFirst()`, `getLast()` | the element, or throws an `EmptyCollectionException` |
| `subList($from, $to)` | a new sequence from `$from` up to, but not including, `$to` |
| `reversed()` | a new sequence in reverse order |
| `toArray()` | an array with the elements |
| `isEmpty()`, `count()` | whether there are elements, and how many |

A `foreach` loop goes over the elements as they were when it started, so you can change the sequence inside the loop.

## Finding elements {since=unreleased}

Elements are compared with [`Values::equals()`](/comparison/values). Objects that are [`Equable`](/comparison/equality)
are therefore found by value, and `1` is not equal to `'1'`:

<<< @/examples/collections/sequences.php#find

| Method | Returns |
|---|---|
| `contains($element)` | whether there is an equal element |
| `containsAll($elements)` | whether there is an equal element for each of the given ones |
| `indexOf($element)`, `lastIndexOf($element)` | the index of the first or last equal element, or `null` |

## Changing an ArrayList {since=unreleased}

<<< @/examples/collections/sequences.php#change

| Method | Effect |
|---|---|
| `add($element)`, `addLast($element)` | adds at the end |
| `addAll($elements)` | adds several elements at the end |
| `addFirst($element)` | adds at the start |
| `insert($index, $element)` | adds before the element at the index |
| `set($index, $element)` | replaces the element at the index |
| `remove($element)` | removes the first equal element |
| `removeAll($elements)`, `retainAll($elements)` | removes every element that is, or is not, equal to one of the given ones |
| `removeIf($predicate)` | removes every element for which the predicate returns `true` |
| `removeAt($index)`, `removeFirst()`, `removeLast()` | removes one element and returns it |
| `clear()` | removes everything |
| `sort($comparator)` | sorts with a [`Comparator`](/comparison/sorting). Elements with the same position keep their order |

`add()`, `addAll()`, `remove()`, `removeAll()`, `retainAll()` and `removeIf()` return whether the sequence changed.

Adding and removing is fast at both ends. That makes an `ArrayList` suitable as a stack or a queue as well.

## Changing an ImmutableArrayList {since=unreleased}

<<< @/examples/collections/sequences.php#copy

| Method | Returns a sequence |
|---|---|
| `with($element)`, `withAll($elements)` | with elements added at the end |
| `without($element)` | without the first equal element |
| `withoutAll($elements)` | without every element that is equal to one of the given ones |

## Equality {since=unreleased}

Two sequences are equal when they have equal elements in the same order. An `ArrayList` can be equal to an
`ImmutableArrayList`.

<<< @/examples/collections/sequences.php#equality
