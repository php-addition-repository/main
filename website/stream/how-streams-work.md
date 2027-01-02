# How streams work {since=unreleased}

A stream has a source, steps and one result. This page explains what happens between them. See
[Steps and results](./methods) for all methods.

## Nothing runs until you ask for a result {since=unreleased}

A step, such as `filter()` or `map()`, returns a new stream and does nothing else. The elements are read when you ask for a
result, such as with `toArray()` or a `foreach` loop. They then pass through the steps one at a time:

<<< @/examples/stream/how-streams-work.php#lazy

Reading stops as soon as the result is known. Here, `3` is never read.

## A stream can be used once {since=unreleased}

Every step and every result uses up the stream. Using it again throws a `StreamAlreadyUsedException`, whatever the source
is:

<<< @/examples/stream/how-streams-work.php#once

Keep the source instead of the stream, and create a new stream for every result. In a chain of steps you do not notice this
rule, because every step continues with the stream that the previous one returned.

## When the source is read {since=unreleased}

A stream reads its source when you ask for the result. An object that changes between creating the stream and that moment
therefore gives the changed elements. An array does not, because PHP passes it by value:

<<< @/examples/stream/how-streams-work.php#source

The [collections of `par/collections`](/collections/streams) have a `stream()` method, which works the same way.

## Large files {since=unreleased}

A generator as the source reads a file line by line. It can close the file in a `finally` block, which also runs when the
stream stops early:

<<< @/examples/stream/how-streams-work.php#file

Create the generator inside the call to `from()`, as above. If a variable still holds it, the `finally` block waits until
that variable is gone.

A file is then read with little memory, except by two steps: `sorted()` needs all elements at once, and `distinct()`
remembers every different element.

## Streams without an end {since=unreleased}

`iterate()` and `generate()` create elements for as long as you ask for them. Limit them with `limit()` or `takeWhile()`, or
use a result that stops early, such as `findFirst()`:

<<< @/examples/stream/how-streams-work.php#endless

A result that needs every element, such as `toArray()`, never finishes without such a limit. Put the limit before
`sorted()`.
