# par/comparison

Contracts for ordering and equality, and helpers that compare values of any type. They let you compare objects by what they represent
instead of by instance: see [Why equality by value?](./why-equality)

## Installation

```sh
composer require par/comparison
```

## What is in the package

| Type | Purpose |
|---|---|
| [`Comparable`](./ordering) <Since page="comparison/ordering" /> | Contract for objects that can be ordered |
| [`Order`](./ordering#the-order-enum) <Since page="comparison/ordering" /> | Enum with the result of a comparison |
| [`Comparator`](./sorting) <Since page="comparison/sorting" /> | Contract for an order that is separate from the values |
| [`Comparators`](./sorting#creating-a-comparator) <Since page="comparison/sorting" /> | Creates comparators, and tests which value comes first |
| [`IncomparableException`](./ordering#unsupported-values) <Since page="comparison/ordering" /> | Thrown when two values cannot be compared |
| [`Equable`](./equality) <Since page="comparison/equality" /> | Contract for objects that define their own equality |
| [`Hashable`](./hashing) <Since page="comparison/hashing" /> | Contract for equable objects that provide a hash |
| [`UnhashableException`](./hashing#objects-without-a-hash) <Since page="comparison/hashing" /> | Thrown when an equable object does not provide a hash |
| [`Values`](./values) <Since page="comparison/values" /> | Helpers that determine equality between values of any type |

All types are in the `Par\Comparison` namespace, except the exceptions, which are in `Par\Comparison\Exception`.

## Ordering or equality?

Implement `Comparable` when one object can come before another, such as a version or a priority. Implement `Equable` when
two instances can represent the same thing, such as an identifier or an amount of money. A class can implement both.

To sort objects in several ways, or values that are not `Comparable`, use a
[`Comparator`](./sorting#comparable-or-comparator).
