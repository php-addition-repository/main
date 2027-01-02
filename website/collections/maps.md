# Maps {since=unreleased}

A map gives each key a value. Unlike an array, it accepts keys of any type, such as your own objects. `HashMap` can change,
and `ImmutableHashMap` cannot: see [Mutable or immutable?](./mutability)

## Creating a map {since=unreleased}

<<< @/examples/collections/maps.php#create

| Method | Creates a map from |
|---|---|
| `of($key1, $value1, ...)` | one to four keys that are each followed by their value |
| `ofEntries(...$entries)` | any number of `Entry` objects |
| `from($iterable)` | the keys and values of an array or another iterable |

Both classes have the same three methods. `of()` throws PHP's `ArgumentCountError` when a key has no value, or when
there are more than four pairs.

The keys that you give to `of()` and `ofEntries()` must be different. Equal keys are probably a mistake there, so they throw
a `DuplicateKeyException`. An iterable can also contain equal keys, such as a generator. `from()` then keeps the first key
and the last value, as `put()` does:

<<< @/examples/collections/maps.php#duplicate

A map keeps the order in which the keys were added. This differs from Java, where a `HashMap` has no fixed order.

::: warning Array keys that look like a number
PHP changes an array key such as `'1'` into the integer `1`, before `from()` receives the array. Use `of()` or
`ofEntries()` to keep the string.

<<< @/examples/collections/maps.php#array-keys
:::

## Reading a map {since=unreleased}

<<< @/examples/collections/maps.php#read

| Method | Returns |
|---|---|
| `get($key)` | the value, or throws a `KeyNotFoundException` |
| `getOrDefault($key, $default)` | the value, or the default when the key does not exist |
| `containsKey($key)` | whether there is an equal key |
| `containsValue($value)` | whether a key has an equal value. This compares the values one by one |
| `isEmpty()`, `count()` | whether there are keys, and how many |

A key with the value `null` exists, so `getOrDefault()` returns `null` for it.

A `foreach` loop goes over the map as it was when the loop started, so you can change the map inside the loop.

## Objects as keys {since=unreleased}

Keys are compared with [`Values::equals()`](/comparison/values), so an equal object finds the value too:

<<< @/examples/collections/maps.php#objects

The rules are the same as for the [elements of a set](./sets#your-own-objects): a key that defines its own equality must be
[`Hashable`](/comparison/hashing), and must not change in a way that changes its hash. Values can be anything.

## Keys, values and entries {since=unreleased}

<<< @/examples/collections/maps.php#views

| Method | Returns |
|---|---|
| `keySet()` | a [set](./sets) with the keys |
| `values()` | a [sequence](./sequences) with the values |
| `entries()` | a sequence of `Entry` objects with a `key` and a `value` |

Each one is a separate copy. In Java, removing a key from `keySet()` also removes it from the map, but not here. The copies
of a `HashMap` can change, and those of an `ImmutableHashMap` cannot.

A map has no `stream()` itself. Start a [stream](./streams) from one of these copies, such as with
`$ports->entries()->stream()`.

## Changing a HashMap {since=unreleased}

<<< @/examples/collections/maps.php#change

| Method | Effect |
|---|---|
| `put($key, $value)` | adds the key, or replaces the value of the equal key |
| `putAll($entries)` | does the same for each key of an iterable |
| `putIfAbsent($key, $value)` | adds the key, unless there is an equal one. Returns whether the map changed |
| `computeIfAbsent($key, $callback)` | does the same with the result of the callback, and returns the value of the key |
| `remove($key)` | removes the key and its value. Returns whether the map changed |
| `clear()` | removes everything |

Use `computeIfAbsent()` for a value that you only want to determine once:

<<< @/examples/collections/maps.php#compute

## Changing an ImmutableHashMap {since=unreleased}

<<< @/examples/collections/maps.php#copy

| Method | Returns a map |
|---|---|
| `with($key, $value)` | in which the key has this value |
| `withAll($entries)` | in which each key of an iterable has its value |
| `without($key)` | without the key and its value |

`with()` and `without()` copy the whole map, so [avoid them in a loop](./mutability#converting).

## Equality {since=unreleased}

Two maps are equal when they have equal keys with equal values, in any order. A `HashMap` can be equal to an
`ImmutableHashMap`.

<<< @/examples/collections/maps.php#equality

## Static analysis {since=unreleased}

PHPStan cannot know which types an empty map will contain, so tell it:

```php
/** @var HashMap<string, int> $stock */
$stock = HashMap::from([]);
```

The same applies to an empty set or list that you want to change.
