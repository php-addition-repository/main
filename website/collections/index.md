# par/collections

Lists, sets, maps and queues that find their elements by value, in the style of Java's collections. Lists, sets and maps
have a [mutable and an immutable](./mutability) version.

## Installation

```sh
composer require par/collections
```

This also installs [`par/comparison`](/comparison/), which decides whether elements are equal,
[`par/stream`](/stream/), to go over the elements in [steps](./streams), and [`par/types`](/types/), for the `Optional`
that [sorted sets and maps](./sorted#nearest-elements) return.

The package needs version 2 of the [`ds` extension](https://github.com/php-ds/ext-ds). Where you cannot install the
extension, add its polyfill. It is much slower for sets and maps with more than a few hundred elements, and for some
operations on large lists, such as removing the first element:

```sh
composer require par/collections php-ds/php-ds --ignore-platform-req=ext-ds
```

Only this command needs the option, because Composer does not yet see that the polyfill replaces the extension.

## What is in the package

| To read | To change | That never changes | Purpose |
|---|---|---|---|
| `Collection` | `MutableCollection` | `ImmutableCollection` | Contracts that sequences and sets share |
| [`Sequence`](./sequences) <Since page="collections/sequences" /> | `MutableSequence` | `ImmutableSequence` | Contracts for elements with an index |
| | [`ArrayList`](./sequences) | [`ImmutableArrayList`](./sequences) | The classes that you create |
| [`Set`](./sets) <Since page="collections/sets" /> | `MutableSet` | `ImmutableSet` | Contracts for elements that occur once |
| | [`HashSet`](./sets) | [`ImmutableHashSet`](./sets) | The classes that you create |
| [`Map`](./maps) <Since page="collections/maps" /> | `MutableMap` | `ImmutableMap` | Contracts for values with a key |
| | [`HashMap`](./maps) | [`ImmutableHashMap`](./maps) | The classes that you create |
| [`SortedSet`](./sorted), `SortedMap` <Since page="collections/sorted" /> | `MutableSortedSet`, `MutableSortedMap` | `ImmutableSortedSet`, `ImmutableSortedMap` | Contracts for sets and maps that stay in order |
| | [`ArraySortedSet`](./sorted), [`ArraySortedMap`](./sorted#sorted-maps) | [`ImmutableArraySortedSet`](./sorted), [`ImmutableArraySortedMap`](./sorted#sorted-maps) | The classes that you create |
| | [`Queue`](./queues), `Deque` <Since page="collections/queues" /> | | Contracts for taking elements one by one |
| | [`ArrayDeque`](./queues#arraydeque), [`PriorityQueue`](./queues#priorityqueue) | | The classes that you create |

All types are in the `Par\Collections` namespace. The exceptions are in `Par\Collections\Exception`:

| Exception | Thrown when |
|---|---|
| [`IndexOutOfBoundsException`](./sequences#reading-elements) | a sequence does not have the index |
| [`EmptyCollectionException`](./sequences#reading-elements) | you ask for the first or last element, and there is none |
| [`KeyNotFoundException`](./maps#reading-a-map) | a map does not have the key |
| [`DuplicateKeyException`](./maps#creating-a-map) | you create a map with the same key twice |

The last one extends PHP's `InvalidArgumentException`, and the others its `OutOfBoundsException`.
