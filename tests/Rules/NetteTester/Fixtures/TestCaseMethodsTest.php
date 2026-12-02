<?php
declare(strict_types = 1);

namespace NepadaTests\PHPStan\Rules\NetteTester\Fixtures;

use Tester\TestCase;

class TestCaseMethodsTest extends TestCase
{

    /**
     * @dataProvider getValidData
     */
    public static function testValidStatic(int $value): void
    {
    }

    private static function testPrivateStatic(): void
    {
    }

    public static function testStaticWithoutProvider(int $value): void
    {
    }

    /**
     * @dataProvider getValidData
     */
    public function testValidProvider(int $value): void
    {
    }

    /**
     * @dataProvider getProtectedData
     * @DATAPROVIDER getValidData
     */
    public function testValidProtectedProviders(int $value): void
    {
    }

    /**
     * @dataProvider data.ini, foo
     */
    public function testValidFileProviderWithQuery(int $value): void
    {
    }

    public function testWithOptionalParameters(
        int $value = 1,
        int ...$values,
    ): void
    {
    }

    protected function testProtected(): void
    {
    }

    /**
     * @dataProvider missingProvider
     */
    public function testMissingProvider(int $value): void
    {
    }

    /**
     * @dataProvider privateProvider
     */
    public function testPrivateProvider(int $value): void
    {
    }

    /**
     * @dataProvider getData
     */
    public function testTestCaseMethodProvider(int $value): void
    {
    }

    /**
     * @dataProvider missing.ini
     */
    public function testMissingFileProvider(int $value): void
    {
    }

    /**
     * @dataProvider ? optional-missing.ini
     */
    public function testOptionalMissingFileProvider(int $value): void
    {
    }

    /**
     * @dataProvider
     */
    public function testEmptyProvider(int $value): void
    {
    }

    public function testWithoutProvider(int $value): void
    {
    }

    public function helperWithParameters(int $value): void
    {
    }

    /**
     * @return list<array{int}>
     */
    public function getValidData(): array
    {
        return [[1]];
    }

    /**
     * @return list<array{int}>
     */
    protected function getProtectedData(): array
    {
        return [[1]];
    }

    /**
     * @return list<array{int}>
     */
    private function privateProvider(): array
    {
        return [[1]];
    }

}
