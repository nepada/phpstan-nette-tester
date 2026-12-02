<?php
declare(strict_types = 1);

namespace Nepada\PHPStan\Type\NetteTester;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use function in_array;

/**
 * Assert::exception() and Assert::throws() fail unless an exception of the given class is thrown, so they never return null.
 */
class AssertExceptionReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
{

    private const CLASS_PARAMETER = 'class';

    private static function findClassArgument(StaticCall $methodCall): ?Arg
    {
        foreach ($methodCall->getArgs() as $position => $arg) {
            if ($arg->unpack) {
                return null;
            }
            if ($arg->name !== null ? $arg->name->toString() === self::CLASS_PARAMETER : $position === 1) {
                return $arg;
            }
        }

        return null;
    }

    public function getClass(): string
    {
        return 'Tester\Assert';
    }

    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['exception', 'throws'], true);
    }

    public function getTypeFromStaticMethodCall(
        MethodReflection $methodReflection,
        StaticCall $methodCall,
        Scope $scope,
    ): ?Type
    {
        $returnType = ParametersAcceptorSelector::selectFromArgs(
            $scope,
            $methodCall->getArgs(),
            $methodReflection->getVariants(),
        )->getReturnType();
        $returnType = TypeCombinator::removeNull($returnType);

        // Older nette/tester versions do not declare the return type as generic
        $classArg = self::findClassArgument($methodCall);
        if ($classArg !== null) {
            $exceptionType = $scope->getType($classArg->value)->getClassStringObjectType();
            if ($exceptionType->isObject()->yes()) {
                $returnType = TypeCombinator::intersect($returnType, $exceptionType);
            }
        }

        return $returnType;
    }

}
