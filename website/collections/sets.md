# Sets {since=0.1.0}

A set contains every element once, and finds an element quickly however many there are. `HashSet` can change, and
`ImmutableHashSet` cannot: see [Mutable or immutable?](./mutability)

## Creating a set {since=0.1.0}

<<< @/examples/collections/sets.php#create

`from()` accepts any iterable and does not use its keys. Both classes have the same two methods. Of equal elements, the
first one is kept.

A set keeps the order in which the elements were added. This differs from Java, where a `HashSet` has no fixed order. Use
a [sorted set](./sorted) for another order.

## Finding elements {since=0.1.0}

Elements are compared with [`Values::equals()`](/comparison/values), so `80` is not equal to `'80'`:

<<< @/examples/collections/sets.php#find

| Method | Returns |
|---|---|
| `contains($element)` | whether there is an equal element |
| `containsAll($elements)` | whether there is an equal element for each of the given ones |
| `toArray()` | an array with the elements |
| `isEmpty()`, `count()` | whether there are elements, and how many |

A `foreach` loop goes over the elements as they were when it started, so you can change the set inside the loop.

## Your own objects {since=0.1.0}

A set finds an element by its [hash](/comparison/hashing). Objects that define their own equality must therefore be
`Hashable`:

<<< @/examples/collections/sets.php#hashable

Other objects are found by identity, and need nothing extra.

An `Equable` object that is not `Hashable` throws an `UnhashableException`, also when you only look for it. That includes
mutable collections. An immutable one can be an element:

<<< @/examples/collections/sets.php#unhashable

::: warning Do not change an element in a set
When a change to an object changes its hash, the set does not find the object anymore.
:::

## Changing a HashSet {since=0.1.0}

| Method | Effect |
|---|---|
| `add($element)` | adds the element, unless there is an equal one |
| `addAll($elements)` | adds several elements |
| `remove($element)` | removes the equal element |
| `removeAll($elements)`, `retainAll($elements)` | removes every element that is, or is not, equal to one of the given ones |
| `removeIf($predicate)` | removes every element for which the predicate returns `true` |
| `clear()` | removes everything |

All of them except `clear()` return whether the set changed.

Use `addAll()`, `retainAll()` and `removeAll()` for a union, an intersection and a difference:

<<< @/examples/collections/sets.php#combine

## Changing an ImmutableHashSet {since=0.1.0}

<<< @/examples/collections/sets.php#copy

| Method | Returns a set |
|---|---|
| `with($element)`, `withAll($elements)` | with the elements added that were not there yet |
| `without($element)` | without the equal element |
| `withoutAll($elements)` | without every element that is equal to one of the given ones |

`with()` and `without()` copy the whole set, so [avoid them in a loop](./mutability#converting).

## Equality {since=0.1.0}

Two sets are equal when they have equal elements, in any order. A `HashSet` can be equal to an `ImmutableHashSet`, but
never to a sequence.

<<< @/examples/collections/sets.php#equality
