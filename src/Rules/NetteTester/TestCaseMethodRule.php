<?php
declare(strict_types = 1);

namespace Nepada\PHPStan\Rules\NetteTester;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use function count;
use function dirname;
use function is_file;
use function preg_match;
use function preg_match_all;
use function sprintf;
use function str_contains;
use function strtolower;
use function trim;
use const DIRECTORY_SEPARATOR;
use const PREG_SET_ORDER;

/**
 * Reports test methods of Tester\TestCase that would fail before running: missing or private data providers,
 * arguments without a data provider, non-public test methods and invalid #[Throws] attributes.
 *
 * @implements Rule<InClassMethodNode>
 */
class TestCaseMethodRule implements Rule
{

    private const TEST_CASE_CLASS = 'Tester\TestCase';
    private const DATA_PROVIDER_ATTRIBUTE = 'Tester\Attributes\DataProvider';
    private const THROWS_ATTRIBUTE = 'Tester\Attributes\Throws';
    private const TEST_METHOD_PATTERN = '#^test[A-Z0-9_]#';

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    )
    {
    }

    /**
     * Mirrors the @dataProvider handling of Tester\Helpers::parseDocComment().
     *
     * @return list<string>
     */
    private static function parseDataProviderAnnotations(string $docComment): array
    {
        if (preg_match('#^/\*\*(.*?)\*/#ms', $docComment, $content) !== 1) {
            return [];
        }

        preg_match_all('#^[ \t*]*@(\w+)([^\w\r\n].*)?#mi', $content[1], $matches, PREG_SET_ORDER);
        $providers = [];
        foreach ($matches as $match) {
            if (strtolower($match[1]) === 'dataprovider') {
                $providers[] = trim($match[2] ?? '');
            }
        }

        return $providers;
    }

    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    /**
     * @param InClassMethodNode $node
     * @return list<IdentifierRuleError>
     */
    public function processNode(
        Node $node,
        Scope $scope,
    ): array
    {
        $classReflection = $node->getClassReflection();
        if (! $classReflection->is(self::TEST_CASE_CLASS)) {
            return [];
        }

        $methodReflection = $node->getMethodReflection();
        $methodName = $methodReflection->getName();
        if (preg_match(self::TEST_METHOD_PATTERN, $methodName) !== 1) {
            return [];
        }

        // Tester runs the implementation, which is checked on its own
        $classMethod = $node->getOriginalNode();
        if ($classMethod->isAbstract()) {
            return [];
        }

        if (! $methodReflection->isPublic()) {
            return [
                RuleErrorBuilder::message(sprintf('Test method %s::%s() must be public, otherwise Tester fails to run it.', $classReflection->getDisplayName(), $methodName))
                    ->identifier('netteTester.testMethodNotPublic')
                    ->build(),
            ];
        }

        $errors = [];
        $dataProviderAttributes = $this->findAttributes($classMethod, self::DATA_PROVIDER_ATTRIBUTE);
        $dataProviders = [];
        if ($dataProviderAttributes !== []) {
            foreach ($dataProviderAttributes as $attribute) {
                $provider = $this->resolveDataProviderAttribute($attribute, $scope);
                if ($provider !== null) {
                    $dataProviders[] = $provider;
                }
            }
        } else {
            $dataProviders = self::parseDataProviderAnnotations($methodReflection->getDocComment() ?? '');
        }

        foreach ($dataProviders as $provider) {
            $error = $this->checkDataProvider($classReflection, $methodName, $provider);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        if ($dataProviderAttributes === [] && $dataProviders === [] && $classMethod->getParams() !== []) {
            foreach ($methodReflection->getOnlyVariant()->getParameters() as $parameter) {
                if (! $parameter->isOptional()) {
                    $errors[] = RuleErrorBuilder::message(sprintf('Test method %s::%s() has required parameters, but no data provider is configured.', $classReflection->getDisplayName(), $methodName))
                        ->identifier('netteTester.dataProviderMissing')
                        ->build();
                    break;
                }
            }
        }

        foreach ($this->findAttributes($classMethod, self::THROWS_ATTRIBUTE) as $attribute) {
            $error = $this->checkThrowsAttribute($attribute, $classReflection, $methodName, $scope);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    private function checkDataProvider(
        ClassReflection $classReflection,
        string $methodName,
        string $provider,
    ): ?IdentifierRuleError
    {
        $testName = sprintf('%s::%s()', $classReflection->getDisplayName(), $methodName);

        if (str_contains($provider, '.')) {
            // Mirrors Tester\DataProvider::parseAnnotation()
            if (preg_match('#^(\??)\s*([^,\s]+)#', $provider, $match) !== 1) {
                return RuleErrorBuilder::message(sprintf('Data provider \'%s\' of test method %s is invalid.', $provider, $testName))
                    ->identifier('netteTester.dataProviderInvalid')
                    ->build();
            }

            // The file is resolved relative to the runtime class, which may be a subclass in another directory;
            // the optional '?' flag is ignored by TestCase
            $fileName = $classReflection->getFileName();
            if ($classReflection->isAbstract() || $fileName === null) {
                return null;
            }

            $file = dirname($fileName) . DIRECTORY_SEPARATOR . $match[2];
            if (! is_file($file)) {
                return RuleErrorBuilder::message(sprintf('Data provider file \'%s\' of test method %s does not exist.', $match[2], $testName))
                    ->identifier('netteTester.dataProviderFileNotFound')
                    ->build();
            }

            return null;
        }

        if ($provider === '') {
            return RuleErrorBuilder::message(sprintf('Data provider of test method %s is empty.', $testName))
                ->identifier('netteTester.dataProviderInvalid')
                ->build();
        }

        if (preg_match('#\s#', $provider) === 1) {
            return RuleErrorBuilder::message(sprintf('Data provider \'%s\' of test method %s is invalid, a query can be used only with a data provider file.', $provider, $testName))
                ->identifier('netteTester.dataProviderInvalid')
                ->build();
        }

        if ($classReflection->hasNativeMethod('__call')) {
            return null; // the provider may be handled by __call()
        }

        if (! $classReflection->hasNativeMethod($provider)) {
            if ($classReflection->isAbstract()) {
                return null; // the method may be declared in a subclass
            }

            return RuleErrorBuilder::message(sprintf('Data provider method %s::%s() of test method %s does not exist.', $classReflection->getDisplayName(), $provider, $testName))
                ->identifier('netteTester.dataProviderNotFound')
                ->build();
        }

        $providerReflection = $classReflection->getNativeMethod($provider);
        if ($providerReflection->getDeclaringClass()->getName() === self::TEST_CASE_CLASS) {
            return RuleErrorBuilder::message(sprintf('Data provider method %s::%s() of test method %s is a method of %s, not a data provider.', $classReflection->getDisplayName(), $provider, $testName, self::TEST_CASE_CLASS))
                ->identifier('netteTester.dataProviderInvalid')
                ->build();
        }

        // Tester calls the provider from the scope of Tester\TestCase
        if ($providerReflection->isPrivate()) {
            return RuleErrorBuilder::message(sprintf('Data provider method %s::%s() of test method %s must not be private.', $classReflection->getDisplayName(), $provider, $testName))
                ->identifier('netteTester.dataProviderPrivate')
                ->build();
        }

        return null;
    }

    private function checkThrowsAttribute(
        Attribute $attribute,
        ClassReflection $classReflection,
        string $methodName,
        Scope $scope,
    ): ?IdentifierRuleError
    {
        $arg = $this->findArgument($attribute, 0, 'class');
        if ($arg === null) {
            return null;
        }

        $type = $scope->getType($arg->value);
        if ($type->isInteger()->yes()) {
            return null; // E_* constant value
        }

        $constantStrings = $type->getConstantStrings();
        if ($constantStrings === []) {
            return null;
        }

        $testName = sprintf('%s::%s()', $classReflection->getDisplayName(), $methodName);
        foreach ($constantStrings as $constantString) {
            $value = $constantString->getValue();
            if (preg_match('#^E_[A-Z_]+$#D', $value) === 1) {
                if (! $this->reflectionProvider->hasConstant(new Name\FullyQualified($value), null)) {
                    return RuleErrorBuilder::message(sprintf('Attribute #[Throws] of test method %s refers to an unknown error constant %s.', $testName, $value))
                        ->identifier('netteTester.throwsInvalid')
                        ->build();
                }

                continue;
            }

            if (! $this->reflectionProvider->hasClass($value)) {
                return RuleErrorBuilder::message(sprintf('Attribute #[Throws] of test method %s refers to an unknown class %s.', $testName, $value))
                    ->identifier('netteTester.throwsInvalid')
                    ->build();
            }

            $throwsClass = $this->reflectionProvider->getClass($value);
            if (! $throwsClass->is(\Throwable::class)) {
                return RuleErrorBuilder::message(sprintf('Attribute #[Throws] of test method %s refers to class %s, which is not Throwable.', $testName, $throwsClass->getDisplayName()))
                    ->identifier('netteTester.throwsInvalid')
                    ->build();
            }
        }

        return null;
    }

    /**
     * @return list<Attribute>
     */
    private function findAttributes(
        Node\Stmt\ClassMethod $classMethod,
        string $attributeClass,
    ): array
    {
        // nette/tester < 2.7 does not know the attributes and ignores them
        if (! $this->reflectionProvider->hasClass($attributeClass)) {
            return [];
        }

        $attributes = [];
        foreach ($classMethod->attrGroups as $attrGroup) {
            foreach ($attrGroup->attrs as $attribute) {
                if (strtolower($attribute->name->toString()) === strtolower($attributeClass)) {
                    $attributes[] = $attribute;
                }
            }
        }

        return $attributes;
    }

    private function findArgument(
        Attribute $attribute,
        int $position,
        string $name,
    ): ?Arg
    {
        foreach ($attribute->args as $argPosition => $arg) {
            if ($arg->unpack) {
                return null;
            }
            if ($arg->name !== null ? $arg->name->toString() === $name : $argPosition === $position) {
                return $arg;
            }
        }

        return null;
    }

    /**
     * Mirrors Tester\TestCase::resolveTestMeta(), returns null if the provider cannot be resolved statically.
     */
    private function resolveDataProviderAttribute(
        Attribute $attribute,
        Scope $scope,
    ): ?string
    {
        $provider = $this->getConstantStringArgument($attribute, 0, 'provider', $scope);
        if ($provider === null) {
            return null;
        }

        if ($this->findArgument($attribute, 1, 'query') === null) {
            return $provider;
        }

        $query = $this->getConstantStringArgument($attribute, 1, 'query', $scope);
        if ($query === null) {
            return null;
        }

        return $query === '' ? $provider : $provider . ' ' . $query;
    }

    private function getConstantStringArgument(
        Attribute $attribute,
        int $position,
        string $name,
        Scope $scope,
    ): ?string
    {
        $arg = $this->findArgument($attribute, $position, $name);
        if ($arg === null) {
            return null;
        }

        $constantStrings = $scope->getType($arg->value)->getConstantStrings();
        return count($constantStrings) === 1 ? $constantStrings[0]->getValue() : null;
    }

}
