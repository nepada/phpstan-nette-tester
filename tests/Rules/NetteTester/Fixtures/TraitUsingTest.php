<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester\Fixtures;

use Tester\TestCase;

class TraitUsingTest extends TestCase
{

    use TestMethodsTrait;

    /**
     * @return list<array{int}>
     */
    public function getTraitData(): array
    {
        return [[1]];
    }

}
