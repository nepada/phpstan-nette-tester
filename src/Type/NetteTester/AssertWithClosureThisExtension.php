<?php
declare(strict_types = 1);

namespace Nepada\PHPStan\Type\NetteTester;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Type\StaticMethodParameterClosureThisExtension;
use PHPStan\Type\Type;

/**
 * Assert::with() binds the closure to the given object, so $this refers to it and its private members are accessible.
 */
class AssertWithClosureThisExtension implements StaticMethodParameterClosureThisExtension
{

    private const OBJECT_PARAMETER = 'objectOrClass';
    private const CLOSURE_PARAMETER = 'closure';

    private static function findObjectArgument(StaticCall $methodCall): ?Arg
    {
        foreach ($methodCall->getArgs() as $position => $arg) {
            if ($arg->unpack) {
                return null;
            }
            if ($arg->name !== null ? $arg->name->toString() === self::OBJECT_PARAMETER : $position === 0) {
                return $arg;
            }
        }

        return null;
    }

    public function isStaticMethodSupported(
        MethodReflection $methodReflection,
        ParameterReflection $parameter,
    ): bool
    {
        return $methodReflection->getDeclaringClass()->getName() === 'Tester\Assert'
            && $methodReflection->getName() === 'with'
            && $parameter->getName() === self::CLOSURE_PARAMETER;
    }

    public function getClosureThisTypeFromStaticMethodCall(
        MethodReflection $methodReflection,
        StaticCall $methodCall,
        ParameterReflection $parameter,
        Scope $scope,
    ): ?Type
    {
        $objectArg = self::findObjectArgument($methodCall);
        if ($objectArg === null) {
            return null;
        }

        // A class-string binds the closure statically, there is no $this to specify
        $objectType = $scope->getType($objectArg->value);
        if (! $objectType->isObject()->yes()) {
            return null;
        }

        return $objectType;
    }

}
