<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester;

use Nepada\PHPStan\Rules\NetteTester\TestCaseMethodRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tester\Attributes\DataProvider;
use function class_exists;

/**
 * @extends RuleTestCase<TestCaseMethodRule>
 */
class TestCaseMethodRuleTest extends RuleTestCase
{

    protected function getRule(): Rule
    {
        return new TestCaseMethodRule(self::createReflectionProvider());
    }

    public function testRule(): void
    {
        $this->analyse(
            [
                __DIR__ . '/Fixtures/TestCaseMethodsTest.php',
                __DIR__ . '/Fixtures/AbstractTestCase.php',
                __DIR__ . '/Fixtures/Sub/ChildTest.php',
                __DIR__ . '/Fixtures/TraitUsingTest.php',
                __DIR__ . '/Fixtures/TestMethodsTrait.php',
                __DIR__ . '/Fixtures/MagicCallTest.php',
                __DIR__ . '/Fixtures/NotATestCase.php',
            ],
            [
                [
                    'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testPrivateStatic() must be public, otherwise Tester fails to run it.',
                    18,
                ],
                [
                    'Data provider method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TraitUsingTest::missingTraitProvider() of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TraitUsingTest::testFromTraitWithMissingProvider() does not exist.',
                    19,
                ],
                [
                    'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\Sub\\ChildTest::testOverriddenWithoutDocComment() has required parameters, but no data provider is configured.',
                    22,
                ],
                [
                    'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testStaticWithoutProvider() has required parameters, but no data provider is configured.',
                    22,
                ],
                [
                    'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testProtected() must be public, otherwise Tester fails to run it.',
                    55,
                ],
                [
                    'Data provider method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::missingProvider() of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testMissingProvider() does not exist.',
                    62,
                ],
                [
                    'Data provider method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::privateProvider() of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testPrivateProvider() must not be private.',
                    69,
                ],
                [
                    'Data provider method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::getData() of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testTestCaseMethodProvider() is a method of Tester\\TestCase, not a data provider.',
                    76,
                ],
                [
                    'Data provider file \'missing.ini\' of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testMissingFileProvider() does not exist.',
                    83,
                ],
                [
                    'Data provider file \'optional-missing.ini\' of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testOptionalMissingFileProvider() does not exist.',
                    90,
                ],
                [
                    'Data provider of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testEmptyProvider() is empty.',
                    97,
                ],
                [
                    'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\TestCaseMethodsTest::testWithoutProvider() has required parameters, but no data provider is configured.',
                    101,
                ],
            ],
        );
    }

    public function testAttributes(): void
    {
        if (! class_exists(DataProvider::class)) {
            self::markTestSkipped('Attributes are supported since nette/tester 2.7.');
        }

        $this->analyse([__DIR__ . '/Fixtures/AttributesTest.php'], [
            [
                'Data provider method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::missingAttributeProvider() of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testMissingAttributeProvider() does not exist.',
                21,
            ],
            [
                'Data provider \'getValidData foo\' of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testMethodProviderWithQuery() is invalid, a query can be used only with a data provider file.',
                26,
            ],
            [
                'Data provider file \'getValidData\' of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testMethodProviderWithDottedQuery() does not exist.',
                31,
            ],
            [
                'Data provider method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::missingAttributeProvider2() of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testAttributeTakesPrecedence() does not exist.',
                39,
            ],
            [
                'Attribute #[Throws] of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testThrowsUnknownClass() refers to an unknown class NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\MissingException.',
                44,
            ],
            [
                'Attribute #[Throws] of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testThrowsNotThrowable() refers to class stdClass, which is not Throwable.',
                49,
            ],
            [
                'Attribute #[Throws] of test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testThrowsUnknownErrorConstant() refers to an unknown error constant E_UNKNOWN.',
                54,
            ],
        ]);
    }

    public function testAttributesIgnoredByOlderTester(): void
    {
        if (class_exists(DataProvider::class)) {
            self::markTestSkipped('Older nette/tester versions ignore attributes.');
        }

        $this->analyse([__DIR__ . '/Fixtures/AttributesTest.php'], [
            [
                'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testValidAttributeProviders() has required parameters, but no data provider is configured.',
                14,
            ],
            [
                'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testMissingAttributeProvider() has required parameters, but no data provider is configured.',
                21,
            ],
            [
                'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testMethodProviderWithQuery() has required parameters, but no data provider is configured.',
                26,
            ],
            [
                'Test method NepadaTests\\PHPStan\\Rules\\NetteTester\\Fixtures\\AttributesTest::testMethodProviderWithDottedQuery() has required parameters, but no data provider is configured.',
                31,
            ],
        ]);
    }

}
