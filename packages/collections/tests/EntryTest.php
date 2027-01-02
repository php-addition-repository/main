<?php

declare(strict_types=1);

namespace Par\Collections\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Par\Collections\Entry;
use Par\Comparison\Exception\UnhashableException;

#[CoversClass(Entry::class)]
final class EntryTest extends TestCase
{
    public function testEntriesAreEqualWhenKeyAndValueAre(): void
    {
        $entry = new Entry(new Word('a'), 1);

        self::assertTrue($entry->equals(new Entry(new Word('A'), 1)));
        self::assertSame($entry->hash(), (new Entry(new Word('A'), 1))->hash());
        self::assertFalse($entry->equals(new Entry(new Word('b'), 1)));
        self::assertFalse($entry->equals(new Entry(new Word('a'), 2)));
        self::assertFalse($entry->equals(new Word('a')));
        self::assertFalse($entry->equals(null));
    }

    public function testAnEntryWithAnUnhashableValueHasNoHash(): void
    {
        $this->expectException(UnhashableException::class);

        (new Entry('a', new Unhashable()))->hash();
    }
}
