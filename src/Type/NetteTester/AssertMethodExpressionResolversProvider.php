<?php
declare(strict_types = 1);

namespace Nepada\PHPStan\Type\NetteTester;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Node\Expr\TypeExpr;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\UnionType;
use function array_key_exists;
use function ltrim;

final class AssertMethodExpressionResolversProvider
{

    /**
     * @var array<string, \Closure(Scope $scope, Arg $value): Expr|\Closure(Scope $scope, Arg $value1, Arg $value2): ?Expr>|NULL
     */
    private static ?array $resolvers = null;

    /**
     * @var array<string, \Closure(Scope $scope, Arg $value): Expr>|NULL
     */
    private static ?array $typeResolvers = null;

    /**
     * @var array<string, int>|NULL
     */
    private static ?array $requiredArgumentCounts = null;

    /**
     * instanceof checks only the runtime class of the object, not enum cases or generic type arguments.
     */
    private static function toInstanceofClassType(Type $type): Type
    {
        return TypeTraverser::map($type, static function (Type $type, callable $traverse): Type {
            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            $classNames = $type->getObjectClassNames();
            if (count($classNames) === 1 && ($type->isEnum()->yes() || $type instanceof GenericObjectType)) {
                return new ObjectType($classNames[0]);
            }

            return $type;
        });
    }

    /**
     * @return array<string, \Closure(Scope $scope, Arg $value): Expr|\Closure(Scope $scope, Arg $value1, Arg $value2): ?Expr>
     */
    public static function getResolvers(): array
    {
        if (self::$resolvers === null) {
            self::$resolvers = [
                'null' => fn (Scope $scope, Arg $expr): Expr => new Identical(
                    $expr->value,
                    new ConstFetch(new Name('null')),
                ),
                'notNull' => fn (Scope $scope, Arg $expr): Expr => new NotIdentical(
                    $expr->value,
                    new ConstFetch(new Name('null')),
                ),
                'true' => fn (Scope $scope, Arg $expr): Expr => new Identical(
                    $expr->value,
                    new ConstFetch(new Name('true')),
                ),
                'false' => fn (Scope $scope, Arg $expr): Expr => new Identical(
                    $expr->value,
                    new ConstFetch(new Name('false')),
                ),
                'truthy' => fn (Scope $scope, Arg $expr): Expr => new Equal(
                    $expr->value,
                    new ConstFetch(new Name('true')),
                ),
                'falsey' => fn (Scope $scope, Arg $expr): Expr => new Equal(
                    $expr->value,
                    new ConstFetch(new Name('false')),
                ),
                'nan' => fn (Scope $scope, Arg $value): Expr => new BooleanAnd(
                    new FuncCall(
                        new Name('is_float'),
                        [$value],
                    ),
                    new FuncCall(
                        new Name('is_nan'),
                        [$value],
                    ),
                ),
                'same' => fn (Scope $scope, Arg $value1, Arg $value2): Expr => new Identical(
                    $value1->value,
                    $value2->value,
                ),
                'notSame' => fn (Scope $scope, Arg $value1, Arg $value2): Expr => new NotIdentical(
                    $value1->value,
                    $value2->value,
                ),
                'type' => function (Scope $scope, Arg $typeArg, Arg $valueArg): ?Expr {
                    $typeArgType = $scope->getType($typeArg->value);
                    if ($typeArgType->isObject()->yes()) {
                        return new Instanceof_($valueArg->value, new TypeExpr(self::toInstanceofClassType($typeArgType)));
                    }

                    $constantStrings = $typeArgType->getConstantStrings();
                    if (count($constantStrings) === 0) {
                        return null;
                    }

                    $typeResolvers = self::getTypeResolvers();
                    $expr = null;
                    foreach ($constantStrings as $constantString) {
                        $typeValue = $constantString->getValue();
                        if (array_key_exists($typeValue, $typeResolvers)) {
                            $typeExpr = $typeResolvers[$typeValue]($scope, $valueArg);
                        } else {
                            $className = ltrim($typeValue, '\\');
                            if ($className === '') {
                                return null;
                            }
                            $typeExpr = new Instanceof_($valueArg->value, new Name($className));
                        }
                        $expr = $expr === null
                            ? $typeExpr
                            : new BooleanOr($expr, $typeExpr);
                    }

                    return $expr;
                },
                'count' => fn (Scope $scope, Arg $count, Arg $value): Expr => new BooleanAnd(
                    new BooleanOr(
                        new FuncCall(
                            new Name('is_array'),
                            [$value],
                        ),
                        new Instanceof_(
                            $value->value,
                            new Name(\Countable::class),
                        ),
                    ),
                    new Identical(
                        new FuncCall(
                            new Name('count'),
                            [$value],
                        ),
                        $count->value,
                    ),
                ),
                'hasKey' => fn (Scope $scope, Arg $key, Arg $value): Expr => new FuncCall(
                    new Name('array_key_exists'),
                    [$key, $value],
                ),
                'hasNotKey' => fn (Scope $scope, Arg $key, Arg $value): Expr => new BooleanNot(
                    new FuncCall(
                        new Name('array_key_exists'),
                        [$key, $value],
                    ),
                ),
            ];
        }

        return self::$resolvers;
    }

    /**
     * Number of `Arg` parameters (i.e. excluding the leading `Scope`) each resolver needs to be called with.
     *
     * @return array<string, int>
     */
    public static function getRequiredArgumentCounts(): array
    {
        if (self::$requiredArgumentCounts === null) {
            $requiredArgumentCounts = [];
            foreach (self::getResolvers() as $name => $resolver) {
                $requiredArgumentCounts[$name] = (new \ReflectionFunction($resolver))->getNumberOfRequiredParameters() - 1;
            }
            self::$requiredArgumentCounts = $requiredArgumentCounts;
        }

        return self::$requiredArgumentCounts;
    }

    /**
     * @return array<string, \Closure(Scope $scope, Arg $value): Expr>
     */
    private static function getTypeResolvers(): array
    {
        if (self::$typeResolvers === null) {
            self::$typeResolvers = [
                'list' => fn (Scope $scope, Arg $value): Expr => new BooleanAnd(
                    new FuncCall(
                        new Name('is_array'),
                        [$value],
                    ),
                    new FuncCall(
                        new Name('array_is_list'),
                        [$value],
                    ),
                ),
                'array' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_array'),
                    [$value],
                ),
                'bool' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_bool'),
                    [$value],
                ),
                'callable' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_callable'),
                    [$value],
                ),
                'float' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_float'),
                    [$value],
                ),
                'int' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_int'),
                    [$value],
                ),
                'integer' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_int'),
                    [$value],
                ),
                'null' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_null'),
                    [$value],
                ),
                'object' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_object'),
                    [$value],
                ),
                'resource' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_resource'),
                    [$value],
                ),
                'scalar' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_scalar'),
                    [$value],
                ),
                'string' => fn (Scope $scope, Arg $value): Expr => new FuncCall(
                    new Name('is_string'),
                    [$value],
                ),
            ];
        }

        return self::$typeResolvers;
    }

}
