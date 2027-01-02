# Hashing {since=unreleased}

A hash is an integer or string that helps to find a value quickly. Instead of comparing a value with every other value, a
set or map only compares it with values that have the same hash.

## Implementing Hashable {since=unreleased}

Implement `Hashable` instead of `Equable` when objects must be found by value. It adds the method `hash()` to `Equable`:

<<< @/examples/comparison/hashing.php#implement

<<< @/examples/comparison/hashing.php#use

- Equal objects must have the same hash. Base it on the same properties as `equals()`, and change them in the same way,
  such as `strtolower()` here.
- Different objects may have the same hash, because `equals()` decides. Many of them make searching slow, though.
- The hash must not change while the object is used in a set or as a key. A `readonly` class helps.

## Hashing any value {since=unreleased}

`Values::hash()` returns a hash for a value of any type. Values that are equal according to
[`Values::equals()`](./values) have the same hash. Pass an array to combine several properties:

<<< @/examples/comparison/hashing.php#combine

| Value | Hash is based on |
|---|---|
| Scalars and `null` | the type and value |
| Arrays | the keys, the hashes of the items, and their order |
| Enum cases | the names of the enum and the case |
| `Hashable` objects | their own `hash()` |
| Date-times | the class, timezone and moment in time |
| Other objects | the instance |

The hash of an ordinary object is only valid while that object exists, and differs between processes. Do not store it.

## Objects without a hash {since=unreleased}

`Values::hash()` throws an `UnhashableException` for an object that is `Equable` but not `Hashable`, also inside an array.
Two instances of such a class can be equal, but only the class knows which properties decide that. A hash based on the
instance would differ for equal objects, so they would not be found.

<<< @/examples/comparison/hashing.php#unhashable
