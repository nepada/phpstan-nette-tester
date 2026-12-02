<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester\Fixtures;

class NotATestCase
{

    protected function testProtected(int $value): void
    {
    }

}
