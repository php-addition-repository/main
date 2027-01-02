<?php

declare(strict_types=1);

// #region lazy
use Par\Stream\Stream;

$first = Stream::of(1, 2, 3)
    ->peek(function (int $number): void {
        echo "reading $number\n";
    })
    ->filter(fn (int $number): bool => $number > 1);

echo "nothing read yet\n";

var_dump($first->findFirst()->get());

// => nothing read yet
// => reading 1
// => reading 2
// => int(2)
// #endregion lazy

// #region once
use Par\Stream\Exception\StreamAlreadyUsedException;

$numbers = [1, 2, 3];
$stream = Stream::from($numbers);

var_dump($stream->count());  // => int(3)

try {
    $stream->toArray();
} catch (StreamAlreadyUsedException) {
    echo "already used\n";  // => already used
}

var_dump(Stream::from($numbers)->findFirst()->get());  // => int(1)
// #endregion once

// #region source
$object = new ArrayObject(['Ada']);
$array = ['Ada'];

$fromObject = Stream::from($object);
$fromArray = Stream::from($array);

$object[] = 'Grace';
$array[] = 'Grace';

var_dump($fromObject->count());  // => int(2)
var_dump($fromArray->count());   // => int(1)
// #endregion source

// #region file
/**
 * @return Generator<int, string>
 */
function readLines(string $path): Generator
{
    $file = new SplFileObject($path);

    try {
        while (!$file->eof()) {
            yield rtrim($file->fgets(), "\n");
        }
    } finally {
        echo "done with the file\n";
    }
}

$comment = Stream::from(readLines(__FILE__))
    ->filter(fn (string $line): bool => str_starts_with($line, '//'))
    ->findFirst();
// => done with the file

echo $comment->orElse('no comments'), "\n";  // => // #region lazy
// #endregion file

// #region endless
$powers = Stream::iterate(1, fn (int $number): int => $number * 2);

echo implode(', ', $powers->limit(6)->toArray()), "\n";  // => 1, 2, 4, 8, 16, 32
// #endregion endless
