<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester\Fixtures;

use Tester\TestCase;

class MagicCallTest extends TestCase
{

    /**
     * @param array<mixed> $args
     */
    public function __call(
        string $name,
        array $args,
    ): mixed
    {
        return [[1]];
    }

    /**
     * @dataProvider magicData
     */
    public function testMagicProvider(int $value): void
    {
    }

}
