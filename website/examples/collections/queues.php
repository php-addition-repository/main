<?php

declare(strict_types=1);

// #region queue
use Par\Collections\ArrayDeque;

$orders = ArrayDeque::of('first', 'second');
$orders->add('third');

echo $orders->removeFirst(), "\n";            // => first
echo implode(', ', $orders->toArray()), "\n"; // => second, third
// #endregion queue

// #region stack
$pages = ArrayDeque::of('home');
$pages->addLast('search');
$pages->addLast('product');

echo $pages->removeLast(), "\n";  // => product
echo $pages->getLast(), "\n";     // => search
// #endregion stack

// #region priority
use Par\Collections\PriorityQueue;
use Par\Comparison\Comparators;

final readonly class Task
{
    public function __construct(public string $name, public int $priority)
    {
    }
}

$byPriority = Comparators::integers()->using(fn (Task $task): int => $task->priority);

$tasks = PriorityQueue::orderedBy($byPriority);
$tasks->add(new Task('clean up', 9));
$tasks->add(new Task('send invoice', 1));
$tasks->add(new Task('send reminder', 1));

while ($task = $tasks->poll()) {
    echo $task->name, "\n";
}
// => send invoice
// => send reminder
// => clean up
// #endregion priority

// #region highest
$scores = PriorityQueue::from([20, 50, 30], Comparators::integers()->reversed());

echo $scores->getFirst(), "\n";  // => 50
// #endregion highest

// #region empty
use Par\Collections\Exception\EmptyCollectionException;

$empty = ArrayDeque::from([]);

var_dump($empty->poll());  // => NULL

try {
    $empty->removeFirst();
} catch (EmptyCollectionException $exception) {
    echo $exception->getMessage(), "\n";  // => The collection is empty
}
// #endregion empty

// #region equality
var_dump(ArrayDeque::of(1, 2)->equals(ArrayDeque::of(2, 1)));        // => bool(false)
var_dump(PriorityQueue::of(1, 2)->equals(PriorityQueue::of(2, 1)));  // => bool(true)
var_dump(ArrayDeque::of(1, 2)->equals(PriorityQueue::of(1, 2)));     // => bool(false)
// #endregion equality
