# Sorted sets and maps {since=unreleased}

A sorted collection keeps its elements in order while you change it. `ArraySortedSet` sorts its elements, and
`ArraySortedMap` sorts its keys. Both have an [immutable version](./mutability).

## When to use one {since=unreleased}

Use a sorted collection when you keep adding elements and the order must stay right, or when you look for the nearest
element or a range:

<<< @/examples/collections/sorted.php#why

In other cases another collection fits better:

| You need | Use |
|---|---|
| the order every time, while elements are added and removed | `ArraySortedSet` |
| the nearest element, or all elements in a range | `ArraySortedSet` |
| only to know whether an element is there | [`HashSet`](./sets), which finds it faster |
| the order once, when all elements are there | [`ArrayList`](./sequences) with `sort()` |
| to take out the smallest element each time, with duplicates | [`PriorityQueue`](./queues#priorityqueue) |

The same applies to `ArraySortedMap` and [`HashMap`](./maps).

## Creating one {since=unreleased}

<<< @/examples/collections/sorted.php#create

| Method | Order |
|---|---|
| `of(...$elements)` | the natural order of [`Comparators::values()`](/comparison/sorting) |
| `from($elements, $comparator)` | the comparator, or the natural order without one |
| `orderedBy($comparator)` | the comparator, for a collection that is still empty |

A map has the same methods. Its `of()` takes keys and values in turn, and `ofEntries()` takes `Entry` objects, as for a
[`HashMap`](./maps#creating-a-map).

Elements that the comparator cannot compare, such as `1` and `'a'` in the natural order, throw an
`IncomparableException` when you add them. When you look for such an element, it is not found.

## Order and equality {since=unreleased}

The comparator only sorts. [`Values::equals()`](/comparison/values) decides whether two elements are the same, so
elements with the same position can both be in the set. They keep the order in which they were added:

<<< @/examples/collections/sorted.php#same

This differs from Java, where a `TreeSet` sorted by length would drop `one`.

Equal elements must have the same position for the comparator. Otherwise the collection may not find them. The elements do
not need to be [`Hashable`](/comparison/hashing).

::: warning Do not change the position of an element
When a change to an object changes its position, the collection does not find the object anymore.
:::

## Nearest elements {since=unreleased}

<<< @/examples/collections/sorted.php#nearest

| Set | Map | Finds |
|---|---|---|
| `lower($x)` | `lowerEntry($x)` | the last one before `$x` |
| `floor($x)` | `floorEntry($x)` | the last one before `$x`, or at the same position |
| `ceiling($x)` | `ceilingEntry($x)` | the first one after `$x`, or at the same position |
| `higher($x)` | `higherEntry($x)` | the first one after `$x` |

They return an [`Optional`](/types/optional), which is empty when there is no such element.

`getFirst()` and `getLast()` return the element itself, and throw an `EmptyCollectionException` when the set is empty. On
a map they are `getFirstEntry()` and `getLastEntry()`.

## Ranges {since=unreleased}

<<< @/examples/collections/sorted.php#ranges

| Set | Map | Returns |
|---|---|---|
| `headSet($to)` | `headMap($to)` | everything before `$to` |
| `tailSet($from)` | `tailMap($from)` | everything from `$from` |
| `subSet($from, $to)` | `subMap($from, $to)` | everything from `$from` and before `$to` |
| `reversed()` | `reversed()` | everything in the opposite order |

Each one is a separate copy. In Java, a change to a range also changes the original, but not here.

## Sorted maps {since=unreleased}

<<< @/examples/collections/sorted.php#map

`ArraySortedMap` has all methods of a [`HashMap`](./maps). `keySet()`, `values()` and `entries()` are in the order of the
keys, and `keySet()` is a sorted set.

## Changing one {since=unreleased}

`ArraySortedSet` has the methods of a [`HashSet`](./sets#changing-a-hashset), and `ArraySortedMap` those of a
[`HashMap`](./maps#changing-a-hashmap). They can also remove from both ends, with `removeFirst()` and `removeLast()`, or
`removeFirstEntry()` and `removeLastEntry()` on a map. These return what they removed, and throw an
`EmptyCollectionException` when there is nothing to remove.

The immutable versions return a changed copy with the same comparator:

<<< @/examples/collections/sorted.php#immutable

## Equality {since=unreleased}

The order does not count, so a sorted set can be equal to any other set:

<<< @/examples/collections/sorted.php#equality

The order follows from the elements and the comparator. It tells nothing about the set that the elements do not tell
already. In a [list](./sequences) you choose the order yourself, so there it does count. Java does the same with its
`TreeSet` and `HashSet`. For maps, the same rule applies to the entries.

## Serialization {since=unreleased}

A sorted collection with the natural order can be serialized, as long as what it contains can be. With your own comparator,
that comparator must be serializable too. Most comparators contain a closure, which PHP cannot serialize, so they throw an
exception.
