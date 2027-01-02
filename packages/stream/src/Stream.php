<?php

declare(strict_types=1);

namespace Par\Stream;

use Generator;
use InvalidArgumentException;
use Iterator;
use IteratorAggregate;
use Par\Comparison\Comparator;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Exception\UnhashableException;
use Par\Comparison\Order;
use Par\Comparison\Values;
use Par\Stream\Exception\StreamAlreadyUsedException;
use Par\Types\Optional;

use function sprintf;
use function usort;

/**
 * Steps over a series of elements, which pass through one at a time.
 *
 * A step, such as {@see self::filter()}, returns a new stream. Nothing runs, and the source is not read, until a result
 * is requested, such as with {@see self::toArray()} or a `foreach` loop.
 *
 * A stream can be used once. Every step and every result uses it up, and using it again throws a
 * {@see StreamAlreadyUsedException}.
 *
 * @template-covariant E
 *
 * @implements IteratorAggregate<int, E>
 */
final class Stream implements IteratorAggregate
{
    /**
     * @param Generator<int, E>|null $elements null when the stream is used
     */
    private function __construct(private ?Generator $elements)
    {
    }

    /**
     * A copy would make it possible to use the same elements twice.
     */
    private function __clone()
    {
    }

    /**
     * Creates a stream of the given elements.
     *
     * @template T
     *
     * @param T ...$elements
     *
     * @return self<T>
     */
    public static function of(mixed ...$elements): self
    {
        return self::from($elements);
    }

    /**
     * Creates a stream of the elements of the iterable. Its keys are not used.
     *
     * The iterable is read when a result is requested, so elements that are added to a collection before that moment are
     * included. An array is passed by value, so later changes to it are not.
     *
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return self<T>
     *
     * @throws StreamAlreadyUsedException when the iterable is a stream that is already used
     */
    public static function from(iterable $elements): self
    {
        if ($elements instanceof self) {
            return new self($elements->use());
        }

        return new self((static function () use ($elements): Generator {
            foreach ($elements as $element) {
                yield $element;
            }
        })());
    }

    /**
     * Creates a stream without elements.
     *
     * @return self<never>
     */
    public static function empty(): self
    {
        return self::from([]);
    }

    /**
     * Creates a stream without an end: the seed, the result of calling next with the seed, the result of calling next
     * with that result, and so on.
     *
     * @template T
     *
     * @param T $seed
     * @param callable(T): T $next Only called when the element is needed
     *
     * @return self<T>
     */
    public static function iterate(mixed $seed, callable $next): self
    {
        return new self((static function () use ($seed, $next): Generator {
            for ($element = $seed;; $element = $next($element)) {
                yield $element;
            }
        })());
    }

    /**
     * Creates a stream without an end, in which every element is a new result of the supplier.
     *
     * @template T
     *
     * @param callable(): T $supplier Only called when the element is needed
     *
     * @return self<T>
     */
    public static function generate(callable $supplier): self
    {
        return new self((static function () use ($supplier): Generator {
            while (true) {
                yield $supplier();
            }
        })());
    }

    /**
     * Creates a stream with the elements of the first stream, followed by those of the next one, and so on. This uses up
     * all given streams.
     *
     * @template T
     *
     * @param self<T> ...$streams
     *
     * @return self<T>
     *
     * @throws StreamAlreadyUsedException when one of the streams is already used
     */
    public static function concat(self ...$streams): self
    {
        $sources = [];
        foreach ($streams as $stream) {
            $sources[] = $stream->use();
        }

        return new self((static function () use ($sources): Generator {
            foreach ($sources as $source) {
                foreach ($source as $element) {
                    yield $element;
                }
            }
        })());
    }

    /**
     * Keeps the elements that match the predicate.
     *
     * @param callable(E): bool $predicate
     *
     * @return self<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function filter(callable $predicate): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements, $predicate): Generator {
            foreach ($elements as $element) {
                if ($predicate($element)) {
                    yield $element;
                }
            }
        })());
    }

    /**
     * Replaces every element with the result of the mapper.
     *
     * @template R
     *
     * @param callable(E): R $mapper
     *
     * @return self<R>
     *
     * @throws StreamAlreadyUsedException
     */
    public function map(callable $mapper): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements, $mapper): Generator {
            foreach ($elements as $element) {
                yield $mapper($element);
            }
        })());
    }

    /**
     * Replaces every element with all elements of the iterable that the mapper returns, such as an array or a stream.
     * The keys of the iterable are not used.
     *
     * @template R
     *
     * @param callable(E): iterable<R> $mapper
     *
     * @return self<R>
     *
     * @throws StreamAlreadyUsedException
     */
    public function flatMap(callable $mapper): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements, $mapper): Generator {
            foreach ($elements as $element) {
                foreach ($mapper($element) as $result) {
                    yield $result;
                }
            }
        })());
    }

    /**
     * Calls the action with every element that passes this step, and keeps the element. This is useful to see what a
     * stream does.
     *
     * @param callable(E): mixed $action Its return value is ignored
     *
     * @return self<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function peek(callable $action): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements, $action): Generator {
            foreach ($elements as $element) {
                $action($element);

                yield $element;
            }
        })());
    }

    /**
     * Keeps at most the given number of elements from the start. Elements after those are not read.
     *
     * @param int $maximum 0 or more
     *
     * @return self<E>
     *
     * @throws InvalidArgumentException when the number is negative
     * @throws StreamAlreadyUsedException
     */
    public function limit(int $maximum): self
    {
        self::assertNotNegative($maximum);
        $elements = $this->use();

        return new self((static function () use ($elements, $maximum): Generator {
            if ($maximum === 0) {
                return;
            }

            $count = 0;
            foreach ($elements as $element) {
                yield $element;

                // Stops here, and not at the next element, because reading that one can take long or never end.
                if (++$count === $maximum) {
                    return;
                }
            }
        })());
    }

    /**
     * Leaves out the given number of elements from the start.
     *
     * @param int $number 0 or more
     *
     * @return self<E>
     *
     * @throws InvalidArgumentException when the number is negative
     * @throws StreamAlreadyUsedException
     */
    public function skip(int $number): self
    {
        self::assertNotNegative($number);
        $elements = $this->use();

        return new self((static function () use ($elements, $number): Generator {
            $skipped = 0;
            foreach ($elements as $element) {
                if ($skipped < $number) {
                    $skipped++;
                } else {
                    yield $element;
                }
            }
        })());
    }

    /**
     * Keeps the elements before the first one that does not match the predicate.
     *
     * @param callable(E): bool $predicate Not called after the first element that does not match
     *
     * @return self<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function takeWhile(callable $predicate): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements, $predicate): Generator {
            foreach ($elements as $element) {
                if (!$predicate($element)) {
                    return;
                }

                yield $element;
            }
        })());
    }

    /**
     * Leaves out the elements before the first one that does not match the predicate.
     *
     * @param callable(E): bool $predicate Not called after the first element that does not match
     *
     * @return self<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function dropWhile(callable $predicate): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements, $predicate): Generator {
            $dropping = true;
            foreach ($elements as $element) {
                $dropping = $dropping && $predicate($element);

                if (!$dropping) {
                    yield $element;
                }
            }
        })());
    }

    /**
     * Leaves out every element that is equal to an earlier one, according to {@see Values::equals()}.
     *
     * This remembers every different element. Getting a result throws an {@see UnhashableException} when an element is
     * equable but not hashable.
     *
     * @return self<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function distinct(): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements): Generator {
            $seen = [];
            foreach ($elements as $element) {
                $hash = Values::hash($element);

                // Different elements can have the same hash.
                if (!Values::equalsAnyIn($element, $seen[$hash] ?? [])) {
                    $seen[$hash][] = $element;

                    yield $element;
                }
            }
        })());
    }

    /**
     * Sorts the elements. Elements with the same position keep their order.
     *
     * This reads all elements into memory as soon as the first one is needed. Getting a result throws an
     * {@see IncomparableException} when the comparator cannot compare the elements.
     *
     * @param Comparator<E> $comparator
     *
     * @return self<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function sorted(Comparator $comparator): self
    {
        $elements = $this->use();

        return new self((static function () use ($elements, $comparator): Generator {
            $sorted = [];
            foreach ($elements as $element) {
                $sorted[] = $element;
            }
            usort($sorted, $comparator);

            foreach ($sorted as $element) {
                yield $element;
            }
        })());
    }

    /**
     * Returns the elements for a `foreach` loop, with keys that start at 0. The loop can stop early with `break`.
     *
     * @return Iterator<int, E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function getIterator(): Iterator
    {
        return $this->use();
    }

    /**
     * Returns the elements as an array.
     *
     * @return list<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function toArray(): array
    {
        $result = [];
        foreach ($this->use() as $element) {
            $result[] = $element;
        }

        return $result;
    }

    /**
     * Combines all elements into one result. The callback receives the result so far, which is the initial value at
     * first, and the next element. It returns the new result.
     *
     * @template R
     *
     * @param R $initial
     * @param callable(R, E): R $callback
     *
     * @return R the initial value when there are no elements
     *
     * @throws StreamAlreadyUsedException
     */
    public function reduce(mixed $initial, callable $callback): mixed
    {
        $result = $initial;
        foreach ($this->use() as $element) {
            $result = $callback($result, $element);
        }

        return $result;
    }

    /**
     * Counts the elements, which goes over all of them.
     *
     * @return int<0, max>
     *
     * @throws StreamAlreadyUsedException
     */
    public function count(): int
    {
        $count = 0;
        foreach ($this->use() as $ignored) {
            $count++;
        }

        return $count;
    }

    /**
     * Returns the first element, or an empty optional when there are no elements or the first one is null. The other
     * elements are not read.
     *
     * @return Optional<E>
     *
     * @throws StreamAlreadyUsedException
     */
    public function findFirst(): Optional
    {
        foreach ($this->use() as $element) {
            return Optional::fromNullable($element);
        }

        return Optional::empty();
    }

    /**
     * Returns the element that comes first according to the comparator, or an empty optional when there are no elements
     * or that element is null. Of several elements with the same position, this is the first one.
     *
     * @param Comparator<E> $comparator
     *
     * @return Optional<E>
     *
     * @throws IncomparableException when the comparator cannot compare the elements
     * @throws StreamAlreadyUsedException
     */
    public function min(Comparator $comparator): Optional
    {
        return $this->findOutermost($comparator, Order::Lesser);
    }

    /**
     * Returns the element that comes last according to the comparator, or an empty optional when there are no elements
     * or that element is null. Of several elements with the same position, this is the first one.
     *
     * @param Comparator<E> $comparator
     *
     * @return Optional<E>
     *
     * @throws IncomparableException when the comparator cannot compare the elements
     * @throws StreamAlreadyUsedException
     */
    public function max(Comparator $comparator): Optional
    {
        return $this->findOutermost($comparator, Order::Greater);
    }

    /**
     * Determines whether at least one element matches the predicate. Reading stops at the first match.
     *
     * @param callable(E): bool $predicate
     *
     * @return bool false when there are no elements
     *
     * @throws StreamAlreadyUsedException
     */
    public function anyMatch(callable $predicate): bool
    {
        foreach ($this->use() as $element) {
            if ($predicate($element)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determines whether every element matches the predicate. Reading stops at the first element that does not.
     *
     * @param callable(E): bool $predicate
     *
     * @return bool true when there are no elements
     *
     * @throws StreamAlreadyUsedException
     */
    public function allMatch(callable $predicate): bool
    {
        foreach ($this->use() as $element) {
            if (!$predicate($element)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determines whether no element matches the predicate. Reading stops at the first match.
     *
     * @param callable(E): bool $predicate
     *
     * @return bool true when there are no elements
     *
     * @throws StreamAlreadyUsedException
     */
    public function noneMatch(callable $predicate): bool
    {
        return !$this->anyMatch($predicate);
    }

    /**
     * Returns the elements and marks the stream as used.
     *
     * The stream lets go of the generator, so that the generator ends, and runs its `finally` blocks, as soon as the
     * result is known.
     *
     * @return Generator<int, E>
     */
    private function use(): Generator
    {
        $elements = $this->elements ?? throw StreamAlreadyUsedException::create();
        $this->elements = null;

        return $elements;
    }

    /**
     * Returns the first element that has the given order compared with all others that have another position.
     *
     * @param Comparator<E> $comparator
     *
     * @return Optional<E>
     */
    private function findOutermost(Comparator $comparator, Order $order): Optional
    {
        $isFirst = true;
        $found = null;
        foreach ($this->use() as $element) {
            // Null can be an element, so it cannot mean that there was no element yet.
            if ($isFirst || $comparator->compare($element, $found) === $order) {
                $isFirst = false;
                $found = $element;
            }
        }

        return Optional::fromNullable($found);
    }

    private static function assertNotNegative(int $number): void
    {
        if ($number < 0) {
            throw new InvalidArgumentException(sprintf('The number of elements must not be negative, %d given', $number));
        }
    }
}
