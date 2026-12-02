<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Type\NetteTester\Fixtures;

use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tester\Assert;
use Throwable;
use function PHPStan\Testing\assertType;
use function rand;

class AssertException
{

    public function testException(): void
    {
        $e = Assert::exception(fn () => throw new LogicException(), LogicException::class);
        assertType(LogicException::class, $e);
    }

    public function testThrows(): void
    {
        $e = Assert::throws(fn () => throw new LogicException(), LogicException::class, 'message', 1);
        assertType(LogicException::class, $e);
    }

    public function testNamedArguments(): void
    {
        $e = Assert::exception(class: InvalidArgumentException::class, function: fn () => throw new InvalidArgumentException());
        assertType(InvalidArgumentException::class, $e);
    }

    public function testMultipleClasses(): void
    {
        $class = rand(0, 1) > 0 ? LogicException::class : RuntimeException::class;
        $e = Assert::exception(fn () => throw new LogicException(), $class);
        assertType('LogicException|RuntimeException', $e);
    }

    public function testGenericClassString(string $class): void
    {
        $e = Assert::exception(fn () => throw new LogicException(), $class);
        assertType(Throwable::class, $e);
    }

    public function testSubclass(): void
    {
        $e = AssertExceptionSubclass::exception(fn () => throw new LogicException(), LogicException::class);
        assertType(LogicException::class, $e);
    }

    /**
     * @param class-string<LogicException> $class
     */
    public function testClassStringOfClass(string $class): void
    {
        $e = Assert::exception(fn () => throw new LogicException(), $class);
        assertType(LogicException::class, $e);
        assertType('string', $e->getMessage());
    }

    /**
     * @template T of Throwable
     * @param class-string<T> $class
     */
    public function testTemplateClassString(string $class): void
    {
        $e = Assert::exception(fn () => throw new LogicException(), $class);
        assertType('T of Throwable (method NepadaTests\\PHPStan\\Type\\NetteTester\\Fixtures\\AssertException::testTemplateClassString(), argument)', $e);
    }

    public function testMessageAndCode(): void
    {
        $e = Assert::exception(fn () => throw new LogicException('message', 1), LogicException::class, 'message', code: 1);
        assertType(LogicException::class, $e);

        $e = Assert::throws(code: 1, class: LogicException::class, function: fn () => throw new LogicException('', 1));
        assertType(LogicException::class, $e);
    }

    public function testThrowable(): void
    {
        $e = Assert::exception(fn () => throw new LogicException(), Throwable::class);
        assertType(Throwable::class, $e);
    }

}
