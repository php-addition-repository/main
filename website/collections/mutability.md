# Mutable or immutable? {since=unreleased}

A mutable collection changes when you add or remove an element. An immutable collection always has the same elements, and
returns a changed copy instead:

<<< @/examples/collections/mutability.php#difference

## Choosing a type {since=unreleased}

Use the least demanding type that your code needs:

| Your function | Parameter type |
|---|---|
| only reads | `Sequence` |
| changes the sequence of the caller | `MutableSequence` |
| keeps the sequence, such as in a property | `ImmutableSequence` |

Sets and maps have the same three types, such as `Set`, `MutableSet` and `ImmutableSet`. [Queues](./queues) are always
mutable, because you use them to take elements out.

`Sequence` accepts both versions. It does not promise that the elements stay the same, because other code can still change
a mutable sequence that you received as a `Sequence`.

Immutable collections are [`Hashable`](/comparison/hashing) as long as what they contain is. Mutable collections are not,
because their hash could change.

## Converting {since=unreleased}

<<< @/examples/collections/mutability.php#convert

Converting is fast for a collection of any size. Both collections share their data until you
change the mutable one. Only then is it copied, once.

::: tip Making many changes
`with()` and `without()` copy the whole collection on every call, so avoid them in a loop. Use `withAll()`, or make the
changes on the result of `toMutable()`.
:::

## Static analysis {since=unreleased}

PHPStan reports a call to `add()` on an immutable collection, because that method does not exist. It also knows the type of
the elements:

- An `ArrayList<Dog>` is accepted as a `Sequence<Animal>`, and an `ImmutableArrayList<Dog>` as an
  `ImmutableSequence<Animal>`.
- An `ArrayList<Dog>` is not accepted as a `MutableSequence<Animal>`, because a cat could then be added to it.
- `with()` adds the type of the new element. An `ImmutableArrayList<int>` with a string becomes an
  `ImmutableArrayList<int|string>`.
