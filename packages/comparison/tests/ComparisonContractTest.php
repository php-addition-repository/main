<?php

declare(strict_types=1);

namespace Par\Comparison\Tests;

use Par\Comparison\Comparable;
use Par\Comparison\Equable;
use Par\Comparison\Exception\IncomparableException;
use Par\Comparison\Order;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionNamedType;
use TypeError;

#[CoversNothing]
final class ComparisonContractTest extends TestCase
{
    public function testOrderHasTheThreeExpectedCases(): void
    {
        self::assertSame(-1, Order::Lesser->value);
        self::assertSame(0, Order::Equal->value);
        self::assertSame(1, Order::Greater->value);
    }

    public function testOrderCanBeInverted(): void
    {
        self::assertSame(Order::Greater, Order::Lesser->invert());
        self::assertSame(Order::Equal, Order::Equal->invert());
        self::assertSame(Order::Lesser, Order::Greater->invert());
    }

    public function testComparableUsesSelfAsTheParameterType(): void
    {
        $type = (new ReflectionMethod(Comparable::class, 'compare'))->getParameters()[0]->getType();

        self::assertInstanceOf(ReflectionNamedType::class, $type);
        // PHP 8.5 resolves "self" to the declaring interface name in reflection.
        self::assertContains($type->getName(), ['self', Comparable::class]);
    }

    public function testEquableUsesNullableSelfAsTheParameterType(): void
    {
        $type = (new ReflectionMethod(Equable::class, 'equals'))->getParameters()[0]->getType();

        self::assertInstanceOf(ReflectionNamedType::class, $type);
        // PHP 8.5 resolves "self" to the declaring interface name in reflection.
        self::assertContains($type->getName(), ['self', Equable::class]);
        self::assertTrue($type->allowsNull());
    }

    public function testComparableImplementationsCanCompareCompatibleHeterogeneousValues(): void
    {
        $first = new IntegerValue(10);
        $second = new AlternateIntegerValue(20);

        self::assertSame(Order::Lesser, $first->compare($second));
        self::assertSame(Order::Greater, $second->compare($first));
    }

    public function testComparableImplementationsRejectUnsupportedComparableValues(): void
    {
        $this->expectException(IncomparableException::class);

        (new IntegerValue(10))->compare(new TextValue());
    }

    public function testCompareRejectsNonComparableArguments(): void
    {
        $this->expectException(TypeError::class);

        (new ReflectionMethod(IntegerValue::class, 'compare'))->invoke(new IntegerValue(10), new \stdClass());
    }

    public function testCompareRejectsNullArguments(): void
    {
        $this->expectException(TypeError::class);

        (new ReflectionMethod(IntegerValue::class, 'compare'))->invoke(new IntegerValue(10), null);
    }

    public function testEquableImplementationsCompareCompatibleHeterogeneousValues(): void
    {
        self::assertTrue((new StringValue('same'))->equals(new AlternateStringValue('same')));
        self::assertFalse((new StringValue('first'))->equals(new AlternateStringValue('second')));
    }

    public function testEquableAcceptsNull(): void
    {
        self::assertFalse((new StringValue('value'))->equals(null));
    }

    public function testEqualsRejectsNonEquableArguments(): void
    {
        $this->expectException(TypeError::class);

        (new ReflectionMethod(StringValue::class, 'equals'))->invoke(new StringValue('value'), new \stdClass());
    }
}

interface IntegerValued extends Comparable
{
    public function value(): int;
}

final readonly class IntegerValue implements IntegerValued
{
    public function __construct(private int $number)
    {
    }

    public function compare(Comparable $other): Order
    {
        if (!$other instanceof IntegerValued) {
            throw IncomparableException::fromValues($this, $other);
        }

        return Order::from($this->number <=> $other->value());
    }

    public function value(): int
    {
        return $this->number;
    }
}

final readonly class AlternateIntegerValue implements IntegerValued
{
    public function __construct(private int $number)
    {
    }

    public function compare(Comparable $other): Order
    {
        if (!$other instanceof IntegerValued) {
            throw IncomparableException::fromValues($this, $other);
        }

        return Order::from($this->number <=> $other->value());
    }

    public function value(): int
    {
        return $this->number;
    }
}

final class TextValue implements Comparable
{
    public function compare(Comparable $other): Order
    {
        throw IncomparableException::fromValues($this, $other);
    }
}

interface StringValued extends Equable
{
    public function value(): string;
}

final readonly class StringValue implements StringValued
{
    public function __construct(private string $text)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof StringValued && $this->text === $other->value();
    }

    public function value(): string
    {
        return $this->text;
    }
}

final readonly class AlternateStringValue implements StringValued
{
    public function __construct(private string $text)
    {
    }

    public function equals(?Equable $other): bool
    {
        return $other instanceof StringValued && $this->text === $other->value();
    }

    public function value(): string
    {
        return $this->text;
    }
}
