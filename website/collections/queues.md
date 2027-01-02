# Queues {since=unreleased}

A queue is a collection from which you take the elements one by one. `ArrayDeque` gives them in the order in which you
added them, and `PriorityQueue` gives the smallest one first. Queues are always mutable.

These queues are in memory. They do not run background jobs.

## ArrayDeque {since=unreleased}

<<< @/examples/collections/queues.php#queue

A deque (pronounced "deck") is a queue with two ends. Add and remove at the same end to use it as a stack:

<<< @/examples/collections/queues.php#stack

An [`ArrayList`](./sequences) has the same methods for both ends. Use an `ArrayDeque` when code should not read or remove
elements by their index.

## PriorityQueue {since=unreleased}

A [comparator](/comparison/sorting) decides which element is the smallest:

<<< @/examples/collections/queues.php#priority

Elements with the same position keep the order in which they were added. This differs from Java, which promises no order
for them. To get the largest element first, reverse the comparator:

<<< @/examples/collections/queues.php#highest

| Method | Creates |
|---|---|
| `orderedBy($comparator)` | an empty queue |
| `from($elements, $comparator)` | a queue with the elements of an iterable. Without a comparator, it uses `Comparators::values()` |
| `of(...$elements)` | a queue with separate elements, ordered by `Comparators::values()` |

The comparator must be able to compare all elements with each other. An element that it cannot compare throws an exception
and is not added.

::: warning Do not change the position of an element in a queue
When a change to an object affects its position, the queue can give the elements in the wrong order. Remove the object,
change it, and add it again.
:::

## Taking elements {since=unreleased}

Choose what should happen when the queue is empty:

| | Throws an `EmptyCollectionException` | Returns `null` |
|---|---|---|
| Look at the first element | `getFirst()` | `peek()` |
| Remove the first element | `removeFirst()` | `poll()` |
| Look at the last element, only in an `ArrayDeque` | `getLast()` | `peekLast()` |
| Remove the last element, only in an `ArrayDeque` | `removeLast()` | `pollLast()` |

<<< @/examples/collections/queues.php#empty

When `null` can be an element, use `isEmpty()` to know whether there are elements left.

## Other methods {since=unreleased}

| Method | Effect |
|---|---|
| `add($element)`, `addAll($elements)` | adds elements: to the end of an `ArrayDeque`, or to their position in a `PriorityQueue` |
| `addFirst($element)`, `addLast($element)` | adds an element at one end, only in an `ArrayDeque` |
| `remove($element)` | removes the first element that is equal |
| `removeAll($elements)`, `retainAll($elements)` | removes every element that is, or is not, equal to one of the given ones |
| `removeIf($predicate)` | removes every element for which the predicate returns `true` |
| `contains($element)`, `containsAll($elements)` | tells whether there are equal elements |
| `toArray()` | returns an array in the order of the queue |
| `toImmutable()` | returns an `ImmutableArrayList` in the order of the queue |

A `foreach` loop goes over the elements in the order of the queue, and does not remove them. Elements are compared with
[`Values::equals()`](/comparison/values).

A `PriorityQueue` is made for adding elements and taking the first one. All methods in the table except `add()` and
`addAll()`, and also `foreach`, sort its elements every time.

## Equality {since=unreleased}

Two queues are equal when they are of the same kind and have equal elements in the same order. An `ArrayDeque` is never
equal to a `PriorityQueue`, because they put a new element in a different place:

<<< @/examples/collections/queues.php#equality

The comparators of two priority queues are not compared, only the order of the elements.

## Serializing {since=unreleased}

A `PriorityQueue` can be serialized when it uses the default order, or when its comparator can be serialized, such as your
own class that implements `Comparator`. The comparators of `Comparators` contain a closure, so `serialize()` throws an
exception for them.
