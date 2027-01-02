<?php

declare(strict_types=1);

// #region introduction
use Par\Types\Exception\NoSuchElementException;
use Par\Types\Optional;
use Par\Types\Result;

enum OrderError
{
    case UnknownProduct;
    case OutOfStock;
}

/**
 * @return Result<int, OrderError>
 */
function findStock(string $product): Result
{
    $stock = ['apple' => 5, 'pear' => 0];

    return isset($stock[$product])
        ? Result::success($stock[$product])
        : Result::failure(OrderError::UnknownProduct);
}

$apples = findStock('apple');
$kiwis = findStock('kiwi');
// #endregion introduction

// #region read
if ($apples->isSuccess()) {
    var_dump($apples->result());      // => int(5)
}

if ($kiwis->isFailure()) {
    var_dump($kiwis->error()->name);  // => string(14) "UnknownProduct"
}

try {
    $kiwis->result();
} catch (NoSuchElementException $exception) {
    var_dump($exception->getMessage());  // => string(37) "Unable to get the result of a failure"
}
// #endregion read

// #region catching
$valid = Result::catching(JsonException::class, fn () => json_decode('[1, 2]', flags: JSON_THROW_ON_ERROR));
$invalid = Result::catching(JsonException::class, fn () => json_decode('[1, 2', flags: JSON_THROW_ON_ERROR));

$isSyntaxError = fn (JsonException $error): bool => $error->getCode() === JSON_ERROR_SYNTAX;

var_dump($valid->isSuccess());                  // => bool(true)
var_dump($invalid->orElseGet($isSyntaxError));  // => bool(true)
// #endregion catching

// #region all
$stock = Result::all(['apple' => findStock('apple'), 'pear' => findStock('pear')]);
$incomplete = Result::all([findStock('apple'), findStock('kiwi'), findStock('pear')]);

echo json_encode($stock->orElse([])), PHP_EOL;  // => {"apple":5,"pear":0}
var_dump($incomplete->isFailure());             // => bool(true)
// #endregion all

// #region optional
$nickname = Optional::fromNullable(null)->toResult(fn () => 'No nickname');

var_dump($nickname->isFailure());              // => bool(true)
var_dump($apples->toOptional()->get());        // => int(5)
var_dump($kiwis->toOptional()->isPresent());   // => bool(false)
// #endregion optional

// #region transform
/**
 * @return Result<int, OrderError>
 */
function takeOne(int $stock): Result
{
    return $stock > 0 ? Result::success($stock - 1) : Result::failure(OrderError::OutOfStock);
}

var_dump($apples->map(fn (int $stock) => $stock * 2)->orElse(0));  // => int(10)
var_dump($apples->flatMap(takeOne(...))->orElse(0));               // => int(4)
var_dump(findStock('pear')->flatMap(takeOne(...))->isFailure());   // => bool(true)

$code = $kiwis->mapError(fn (OrderError $error) => $error === OrderError::UnknownProduct ? 404 : 409);

var_dump($code->equals(Result::failure(404)));  // => bool(true)
// #endregion transform

// #region peek
$kiwis
    ->peekSuccess(fn (int $stock) => var_dump("In stock: {$stock}"))
    ->peekError(function (OrderError $error): void {
        var_dump("Failed: {$error->name}");  // => string(22) "Failed: UnknownProduct"
    });
// #endregion peek

// #region match
$message = $kiwis->match(
    fn (int $stock) => "{$stock} in stock",
    fn (OrderError $error) => match ($error) {
        OrderError::UnknownProduct => 'We do not sell this',
        OrderError::OutOfStock => 'Sold out',
    },
);

var_dump($message);  // => string(19) "We do not sell this"
// #endregion match

// #region fallback
var_dump($kiwis->orElse(0));                                          // => int(0)
var_dump($kiwis->orElseGet(fn (OrderError $error) => $error->name));  // => string(14) "UnknownProduct"

try {
    $kiwis->orElseThrow(fn (OrderError $error) => new DomainException($error->name));
} catch (DomainException $exception) {
    var_dump($exception->getMessage());  // => string(14) "UnknownProduct"
}
// #endregion fallback

// #region equality
var_dump($apples->equals(Result::success(5)));                          // => bool(true)
var_dump($kiwis->equals(Result::failure(OrderError::UnknownProduct)));  // => bool(true)
var_dump(Result::success(5)->equals(Result::failure(5)));               // => bool(false)
// #endregion equality

// #region hash
var_dump($apples->hash() === Result::success(5)->hash());  // => bool(true)
// #endregion hash
