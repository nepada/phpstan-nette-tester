<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Type\NetteTester\Fixtures;

use Tester\Assert;

class AssertWithPrivateAccess
{

    public function test(Bar $bar): void
    {
        Assert::with($bar, function (): void {
            Assert::same(42, $this->secret);
        });
        Assert::with($bar, fn (): int => $this->secret);

        // static closure is not bound to the object
        Assert::with($bar, static fn (): int => $bar->secret);
    }

}
