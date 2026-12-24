<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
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
        // without a fix there is nothing to decide
        return !self::isAvailable() || self::mayHandNullOn($value, $scope, $scope);
    }

    /**
     * @param Scope $scope     the scope of the value, i.e. behind the condition of a ternary or `match (true)`
     * @param Scope $castScope the scope before these conditions, because PHPStan takes every variable in them for defined
     */
    private static function mayHandNullOn(Expr $value, Scope $scope, Scope $castScope): bool
    {
        if ($value instanceof Expr\Variable) {
            return \is_string($value->name) && !$castScope->hasVariableType($value->name)->yes();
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

        // PHPStan forgets that `?->` hands null on if only PHPDoc says that there is no null, e.g. in `$this->find($id)?->address`
        // with `@return ($id is null ? null : User)`
        if (
            ($value instanceof Expr\NullsafePropertyFetch || $value instanceof Expr\NullsafeMethodCall)
            && !$scope->hasExpressionType($value)->yes()
            && TypeCombinator::containsNull($scope->getNativeType($value->var))
        ) {
            return true;
        }

        $branches = self::branches($value, $scope);
        if (self::mayTakeIgnoredBranch($value, $branches, $scope)) {
            return true;
        }

        foreach ($branches as [$branch, $branchScope]) {
            if (self::mayHandNullOn($branch, $branchScope, $castScope)) {
                return true;
            }
        }

        foreach (self::valueSources($value) as $source) {
            if (self::mayHandNullOn($source, $scope, $castScope)) {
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
     * Every branch with the scope in which it runs, because its condition can check the value of the branch.
     *
     * @return list<array{Expr, Scope}>
     */
    private static function branches(Expr $value, Scope $scope): array
    {
        if ($value instanceof Expr\Ternary) {
            $else = [$value->else, $scope->filterByFalseyValue($value->cond)];

            // a value that passed `?:` is not null
            return $value->if === null ? [$else] : [[$value->if, $scope->filterByTruthyValue($value->cond)], $else];
        }

        if ($value instanceof Expr\BinaryOp\Coalesce) {
            return [[$value->right, $scope]];
        }

        if ($value instanceof Expr\AssignOp\Coalesce) {
            return [[$value->expr, $scope]];
        }

        if (!$value instanceof Expr\Match_) {
            return [];
        }

        $branches = [];
        // PHPStan can also take another subject for always true, although it may be false at runtime
        $isMatchTrue = $value->cond instanceof Expr\ConstFetch && $value->cond->name->toLowerString() === 'true';
        foreach ($value->arms as $arm) {
            $conditions = $isMatchTrue ? $arm->conds ?? [] : [];
            $branches[] = [$arm->body, \count($conditions) === 1 ? $scope->filterByTruthyValue($conditions[0]) : $scope];
            foreach ($conditions as $condition) {
                $scope = $scope->filterByFalseyValue($condition);
            }
        }

        return $branches;
    }

    /**
     * PHPStan leaves out the type of a branch if it takes the condition for always true or always false. At runtime the
     * condition may read one of these nulls, too, so that the branch is taken.
     *
     * @param list<array{Expr, Scope}> $branches
     */
    private static function mayTakeIgnoredBranch(Expr $value, array $branches, Scope $scope): bool
    {
        // an earlier check of the whole expression can hide the type of the right side, so ask for one that nobody checked
        $chosen = $value instanceof Expr\BinaryOp\Coalesce && $scope->hasExpressionType($value)->yes()
            ? new Expr\BinaryOp\Coalesce($value->left, new Expr\ErrorSuppress($value->right))
            : $value;
        $nativeType = self::withWholeClass($scope->getNativeType($chosen));
        // `is_null($user->address)` is only constant together with PHPDoc, then the native type has every branch
        $type = self::withWholeClass($scope->getType($chosen));

        foreach ($branches as [$branch, $branchScope]) {
            if (
                !$nativeType->isSuperTypeOf($branchScope->getNativeType($branch))->yes()
                || !$type->isSuperTypeOf($branchScope->getType($branch))->yes()
                || self::isImpossible($branchScope->getType($branch), $scope)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * `new Foo()` and `$this` have a narrower type than Foo, but every Foo has the same typed properties. Two closures can
     * return different types, and a part of an intersection type has fewer properties.
     */
    private static function withWholeClass(Type $type): Type
    {
        $classNames = $type->getObjectClassNames();

        return \count($classNames) === 1 && $classNames[0] !== \Closure::class
            ? TypeCombinator::union($type, new ObjectType($classNames[0]))
            : $type;
    }

    /**
     * PHPStan can also give the ignored branch, or the result of a closure in it, the type never. `throw` has an explicit
     * never.
     */
    private static function isImpossible(Type $branchType, Scope $scope): bool
    {
        $types = [$branchType];
        if ($branchType->getObjectClassNames() === [\Closure::class]) {
            foreach ($branchType->getCallableParametersAcceptors($scope) as $acceptor) {
                $types[] = $acceptor->getReturnType();
            }
        }

        foreach ($types as $type) {
            if ($type instanceof NeverType && !$type->isExplicit()) {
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
            || $value instanceof Expr\ErrorSuppress
            || ($value instanceof Expr\ArrowFunction && $value->returnType === null)
        ) {
            return [$value->expr];
        }

        if ($value instanceof Expr\FuncCall && $value->name instanceof Expr) {
            return [$value->name];
        }

        $sources = [];
        if ($value instanceof Expr\Array_) {
            foreach ($value->items as $item) {
                $sources[] = $item->value;
            }
        }

        return $sources;
    }
}
