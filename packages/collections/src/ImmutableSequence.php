<?php

declare(strict_types=1);

namespace Par\Collections;

/**
 * A sequence that always has the same elements. {@see self::with()} adds an element at the end.
 *
 * @template-covariant E
 *
 * @extends Sequence<E>
 * @extends ImmutableCollection<E>
 */
interface ImmutableSequence extends Sequence, ImmutableCollection
{
    /**
     * @template T
     *
     * @param T $element
     *
     * @return ImmutableSequence<E|T>
     */
    public function with(mixed $element): ImmutableSequence;

    /**
     * @template T
     *
     * @param iterable<T> $elements
     *
     * @return ImmutableSequence<E|T>
     */
    public function withAll(iterable $elements): ImmutableSequence;

    /**
     * @return ImmutableSequence<E>
     */
    public function without(mixed $element): ImmutableSequence;

    /**
     * @param iterable<mixed> $elements
     *
     * @return ImmutableSequence<E>
     */
    public function withoutAll(iterable $elements): ImmutableSequence;

    /**
     * @return ImmutableSequence<E>
     */
    public function subList(int $from, int $to): ImmutableSequence;

    /**
     * @return ImmutableSequence<E>
     */
    public function reversed(): ImmutableSequence;

    /**
     * @return MutableSequence<E>
     *
     * @phpstan-ignore generics.variance (safe, because the returned sequence is a new one that nobody else uses)
     */
    public function toMutable(): MutableSequence;
}
