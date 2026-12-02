<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Type\NetteTester\Fixtures;

use LogicException;
use Tester\Assert;
use function PHPStan\Testing\assertType;

class AssertExceptionSubclass extends Assert
{

    public static function testLateStaticBinding(): void
    {
        $e = static::exception(fn () => throw new LogicException(), LogicException::class);
        assertType(LogicException::class, $e);

        $e = self::throws(fn () => throw new LogicException(), LogicException::class);
        assertType(LogicException::class, $e);
    }

}
