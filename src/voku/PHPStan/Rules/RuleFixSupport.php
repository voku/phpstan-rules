<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Decides whether a rule may offer a fix.
 *
 * Rule fixes (`fixNode()`) only execute on PHPStan >= 2.3.5, which also introduced `removeNode()`.
 * Kept outside the rule classes: PHPStan reports runtime reflection inside a Rule
 * (phpstanApi.runtimeReflection), and method_exists() is "always true" when analysed against 2.3.5.
 *
 * @internal
 */
final class RuleFixSupport
{
    public static function isAvailable(): bool
    {
        return (new \ReflectionClass(RuleErrorBuilder::class))->hasMethod('removeNode');
    }

    /**
     * PHPStan types a possibly undefined variable as if it was defined, and a property of `Foo|false` or `?Foo` like
     * the property of Foo, but at runtime an undefined variable and a property of anything but an object read as null.
     * Follows every expression that hands such a null on; everything else either fails with it or has a type of its own.
     */
    public static function mayReadUntypedNull(Expr $value, Scope $scope): bool
    {
        if ($value instanceof Expr\Variable) {
            return \is_string($value->name) && !$scope->hasVariableType($value->name)->yes();
        }

        if (
            ($value instanceof Expr\PropertyFetch || $value instanceof Expr\NullsafePropertyFetch || $value instanceof Expr\ArrayDimFetch)
            && self::mayReadFromWrongType($value, $scope->getNativeType($value->var))
        ) {
            return true;
        }

        if ($value instanceof Expr\Closure) {
            return $value->returnType === null;
        }

        if (self::mayTakeIgnoredBranch($value, $scope)) {
            return true;
        }

        foreach (self::valueSources($value) as $source) {
            if (self::mayReadUntypedNull($source, $scope)) {
                return true;
            }
        }

        return false;
    }

    /**
     * PHPStan knows nothing about `mixed`, so a type below it comes from a check like `$row->owner instanceof Foo`.
     *
     * @param Expr\PropertyFetch|Expr\NullsafePropertyFetch|Expr\ArrayDimFetch $read
     */
    private static function mayReadFromWrongType(Expr $read, Type $receiverType): bool
    {
        if ($receiverType instanceof MixedType) {
            return false;
        }

        if ($read instanceof Expr\ArrayDimFetch) {
            return TypeCombinator::containsNull($receiverType) || !$receiverType->isOffsetAccessible()->yes();
        }

        // `?->` hands null on, which PHPStan knows
        $receiverType = $read instanceof Expr\NullsafePropertyFetch ? TypeCombinator::removeNull($receiverType) : $receiverType;

        return !$receiverType->isObject()->yes();
    }

    /**
     * PHPStan leaves out the type of a branch if it takes the condition for always true or always false. At runtime the
     * condition may read one of these nulls, too, so that the branch is taken.
     */
    private static function mayTakeIgnoredBranch(Expr $value, Scope $scope): bool
    {
        // without a fix there is nothing to decide, and in PHPStan 2.1 a filtered scope can change what other rules see
        if (!self::isAvailable()) {
            return false;
        }

        $branches = [];
        if ($value instanceof Expr\Ternary) {
            // a value that passed `?:` is not null
            if ($value->if !== null) {
                $branches[] = [$value->if, $scope->filterByTruthyValue($value->cond)];
            }
            $branches[] = [$value->else, $scope->filterByFalseyValue($value->cond)];
        } elseif ($value instanceof Expr\Match_) {
            foreach ($value->arms as $arm) {
                $branches[] = [$arm->body, $scope];
            }
        }

        // `new Foo()` and `$this` have a narrower type than Foo, but every Foo has the same typed properties
        $type = $scope->getNativeType($value);
        foreach ($type->getObjectClassNames() as $className) {
            $type = TypeCombinator::union($type, new ObjectType($className));
        }

        foreach ($branches as [$branch, $branchScope]) {
            if (!$type->isSuperTypeOf($branchScope->getNativeType($branch))->yes()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<Expr>
     */
    private static function valueSources(Expr $value): array
    {
        if (
            $value instanceof Expr\PropertyFetch
            || $value instanceof Expr\ArrayDimFetch
            // `?->` may end the whole chain with null
            || $value instanceof Expr\NullsafePropertyFetch
            || $value instanceof Expr\NullsafeMethodCall
            || $value instanceof Expr\MethodCall
        ) {
            return [$value->var];
        }

        if (
            $value instanceof Expr\Assign
            || $value instanceof Expr\AssignRef
            || $value instanceof Expr\AssignOp\Coalesce
            || $value instanceof Expr\ErrorSuppress
            || ($value instanceof Expr\ArrowFunction && $value->returnType === null)
        ) {
            return [$value->expr];
        }

        if ($value instanceof Expr\BinaryOp\Coalesce) {
            return [$value->right];
        }

        if ($value instanceof Expr\Ternary) {
            return $value->if === null ? [$value->else] : [$value->if, $value->else];
        }

        if ($value instanceof Expr\FuncCall && $value->name instanceof Expr) {
            return [$value->name];
        }

        $sources = [];
        if ($value instanceof Expr\Match_) {
            foreach ($value->arms as $arm) {
                $sources[] = $arm->body;
            }
        }

        return $sources;
    }
}
