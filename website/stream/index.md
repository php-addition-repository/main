# par/stream

A `Stream` describes steps over a series of elements, such as filtering and sorting. It works with arrays, collections,
generators and every other iterable.

::: warning Not released yet
This package cannot be installed yet.
:::

<<< @/examples/stream/methods.php#introduction

Use it when:

- the elements do not fit in memory together, such as the lines of a large file;
- you may not need all elements, for example to find the first match;
- several steps in a row are hard to read as nested `array_*` functions, or the source is not an array.

For a small array and one step, `array_filter()` or `array_map()` is simpler, and a little faster.

## Installation

```sh
composer require par/stream
```

This also installs [`par/comparison`](/comparison/), for sorting and equality, and [`par/types`](/types/), for results that
may be absent.

## What is in the package

| Type | Purpose |
|---|---|
| [`Stream`](./how-streams-work) <Since page="stream/how-streams-work" /> | Steps over a series of elements |
| [`StreamAlreadyUsedException`](./how-streams-work#a-stream-can-be-used-once) <Since page="stream/how-streams-work" /> | Thrown when you use a stream twice |

`Stream` is in the `Par\Stream` namespace, and the exception is in `Par\Stream\Exception`.
