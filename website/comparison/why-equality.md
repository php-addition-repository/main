# Why equality by value? {since=0.1.0}

Two objects can represent the same thing without being the same instance: two email addresses, two product codes, two
amounts of money. PHP has no way for a class to define when that is the case. `Equable` adds it.

## The problem with === and ==

<<< @/examples/comparison/why-equality.php#problem

- `===` asks whether both variables hold the same instance. Objects that you load or create separately are then never
  equal.
- `==` compares all properties, but with type coercion. Different numeric strings can therefore be equal.

With either operator, the class itself has no say in what equal means.

## Let the class decide

With `Equable`, the rule is in one place, and every comparison uses it. This class ignores the difference between upper
and lower case:

<<< @/examples/comparison/why-equality.php#solution

## Find a value in a list

`in_array()` only knows `===` and `==`. [`Values`](./values) uses the rule of your class:

<<< @/examples/comparison/why-equality.php#list

## Compare without checking types first

`Values::equals()` also accepts `null`, scalars and other values, so generic code needs no special cases. For example, to
detect whether a field has changed:

<<< @/examples/comparison/why-equality.php#change

## When === is fine

Keep using `===` for strings, numbers, booleans and enums. `Equable` is for objects that represent a value.

Continue with [implementing `Equable`](./equality).
