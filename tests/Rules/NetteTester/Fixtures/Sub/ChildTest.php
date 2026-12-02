<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester\Fixtures\Sub;

use NepadaTests\PHPStan\Rules\NetteTester\Fixtures\AbstractTestCase;

class ChildTest extends AbstractTestCase
{

    /**
     * @dataProvider getSubclassData
     */
    public function testImplementedWithProvider(int $value): void
    {
    }

    public function testWidenedToPublic(): void
    {
    }

    public function testOverriddenWithoutDocComment(int $value): void
    {
    }

    /**
     * @return list<array{int}>
     */
    public function getSubclassData(): array
    {
        return [[1]];
    }

}
