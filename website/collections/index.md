# par/collections

Lists, sets and queues that find their elements by value, in the style of Java's collections. Lists and sets have a
[mutable and an immutable](./mutability) version.

::: warning Not released yet
This package cannot be installed yet. Maps will be added later.
:::

## Installation

```sh
composer require par/collections
```

This also installs [`par/comparison`](/comparison/), which decides whether elements are equal, and
[`par/stream`](/stream/), to go over the elements in [steps](./streams).

The package needs version 2 of the [`ds` extension](https://github.com/php-ds/ext-ds). Where you cannot install the
extension, add its polyfill. It is much slower for sets with more than a few hundred elements, and for some operations on
large lists, such as removing the first element:

```sh
composer require par/collections php-ds/php-ds
```

## What is in the package

| To read | To change | That never changes | Purpose |
|---|---|---|---|
| `Collection` | `MutableCollection` | `ImmutableCollection` | Contracts that all collections share |
| [`Sequence`](./sequences) <Since page="collections/sequences" /> | `MutableSequence` | `ImmutableSequence` | Contracts for elements with an index |
| | [`ArrayList`](./sequences) | [`ImmutableArrayList`](./sequences) | The classes that you create |
| [`Set`](./sets) <Since page="collections/sets" /> | `MutableSet` | `ImmutableSet` | Contracts for elements that occur once |
| | [`HashSet`](./sets) | [`ImmutableHashSet`](./sets) | The classes that you create |
| | [`Queue`](./queues), `Deque` <Since page="collections/queues" /> | | Contracts for taking elements one by one |
| | [`ArrayDeque`](./queues#arraydeque), [`PriorityQueue`](./queues#priorityqueue) | | The classes that you create |

All types are in the `Par\Collections` namespace. The exceptions are in `Par\Collections\Exception`:

| Exception | Thrown when |
|---|---|
| [`IndexOutOfBoundsException`](./sequences#reading-elements) | a sequence does not have the index |
| [`EmptyCollectionException`](./sequences#reading-elements) | you ask for the first or last element, and there is none |

Both extend PHP's `OutOfBoundsException`.
