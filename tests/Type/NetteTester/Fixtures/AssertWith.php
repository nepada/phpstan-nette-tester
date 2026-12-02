<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Type\NetteTester\Fixtures;

use Tester\Assert;
use function PHPStan\Testing\assertType;

class AssertWith
{

    public static function testStaticContext(Bar $bar): void
    {
        Assert::with($bar, function (): void {
            assertType(Bar::class, $this);
        });
    }

    public function testObject(Bar $bar): void
    {
        Assert::with($bar, function (): void {
            assertType(Bar::class, $this);
            assertType('int', $this->secret);
        });

        Assert::with($bar, fn () => assertType(Bar::class, $this));
    }

    public function testNamedArguments(Bar $bar): void
    {
        Assert::with(closure: function (): void {
            assertType(Bar::class, $this);
        }, objectOrClass: $bar);
    }

    public function testNullableObject(?Bar $bar): void
    {
        Assert::with($bar ?? Bar::class, function (): void {
            assertType('$this(' . self::class . ')', $this);
        });
    }

    public function testClassString(): void
    {
        Assert::with(Bar::class, function (): void {
            assertType('$this(' . self::class . ')', $this);
        });
    }

    public function testThis(): void
    {
        Assert::with($this, function (): void {
            assertType('$this(' . self::class . ')', $this);
        });
    }

    public function testUnionAndInterface(
        Bar|Foo $union,
        \Countable $interface,
        object $object,
    ): void
    {
        Assert::with($union, function (): void {
            assertType('NepadaTests\\PHPStan\\Type\\NetteTester\\Fixtures\\Bar|NepadaTests\\PHPStan\\Type\\NetteTester\\Fixtures\\Foo', $this);
        });
        Assert::with($interface, function (): void {
            assertType('Countable', $this);
        });
        Assert::with($object, function (): void {
            assertType('object', $this);
        });
    }

    /**
     * @template T of Bar
     * @param T $bar
     */
    public function testTemplate(Bar $bar): void
    {
        Assert::with($bar, function (): void {
            assertType('T of NepadaTests\\PHPStan\\Type\\NetteTester\\Fixtures\\Bar (method NepadaTests\\PHPStan\\Type\\NetteTester\\Fixtures\\AssertWith::testTemplate(), argument)', $this);
        });
    }

    public function testObjectOrClassString(Bar|string $bar): void
    {
        Assert::with($bar, function (): void {
            assertType('$this(' . self::class . ')', $this);
        });
    }

    public function testSubclass(Bar $bar): void
    {
        AssertWithSubclass::with($bar, function (): void {
            assertType(Bar::class, $this);
        });
    }

    public function testMixedNamedArgument(Bar $bar): void
    {
        Assert::with($bar, closure: function (): void {
            assertType(Bar::class, $this);
        });
    }

    public function testUnpackedArguments(): void
    {
        Assert::with(...[new Bar(), function (): void {
            assertType('$this(' . self::class . ')', $this);
        }]);
    }

    public function testReturnType(Bar $bar): void
    {
        // PHPStan resolves TReturn before $this is bound, so an untyped closure gives mixed
        assertType('mixed', Assert::with($bar, fn () => $this->secret));
    }

}
