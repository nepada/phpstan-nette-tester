<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Type\NetteTester;

use PHPStan\Rules\Properties\AccessPropertiesRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<AccessPropertiesRule>
 */
class AssertWithPrivateAccessTest extends RuleTestCase
{

    /**
     * @return list<string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon'];
    }

    public function testPrivatePropertyAccess(): void
    {
        $this->analyse([__DIR__ . '/Fixtures/AssertWithPrivateAccess.php'], [
            ['Access to private property NepadaTests\PHPStan\Type\NetteTester\Fixtures\Bar::$secret.', 19],
        ]);
    }

    protected function getRule(): Rule
    {
        // @phpstan-ignore phpstanApi.classConstant (rules are not covered by the BC promise, acceptable in tests)
        return self::getContainer()->getByType(AccessPropertiesRule::class);
    }

}
