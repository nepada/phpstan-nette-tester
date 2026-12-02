<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester\Fixtures;

trait TestMethodsTrait
{

    /**
     * @dataProvider getTraitData
     */
    public function testFromTrait(int $value): void
    {
    }

    /**
     * @dataProvider missingTraitProvider
     */
    public function testFromTraitWithMissingProvider(int $value): void
    {
    }

}
