<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester\Fixtures;

use Tester\TestCase;

abstract class AbstractTestCase extends TestCase
{

    abstract public function testImplementedWithProvider(int $value): void;

    abstract protected function testWidenedToPublic(): void;

    /**
     * @dataProvider child.ini
     */
    public function testFileProviderNextToSubclass(int $value): void
    {
    }

    /**
     * @dataProvider getSubclassData
     */
    public function testProviderDeclaredInSubclass(int $value): void
    {
    }

    /**
     * @dataProvider getValidData
     */
    public function testOverriddenWithoutDocComment(int $value): void
    {
    }

}
