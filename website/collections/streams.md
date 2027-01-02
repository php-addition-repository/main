# Streams {since=unreleased}

`stream()` starts a [`Stream`](/stream/) with the elements of a collection. Use it to filter, map, sort or search in several
steps, without creating a collection for each step:

<<< @/examples/collections/streams.php#steps

`from()` turns the stream into a collection again. Choose the kind that you need: a set keeps each element once.

## When the collection is read {since=unreleased}

The stream reads the collection when you ask for a result. An element that is added before that moment is included, also
when you added it after the call to `stream()`:

<<< @/examples/collections/streams.php#late

Changes while the stream runs do not affect it. To fix the elements earlier, call `toImmutable()` first:
`$names->toImmutable()->stream()`.

See [How streams work](/stream/how-streams-work) for what else to know, such as that a stream can be used once.
