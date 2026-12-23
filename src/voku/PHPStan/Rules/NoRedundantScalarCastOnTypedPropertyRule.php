<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\Php\PhpPropertyReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\BooleanType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\VerbosityLevel;

/**
 * Reports a scalar cast of a property whose native type already is exactly that scalar:
 *
 *     (int) $row->id   // `public int $id`
 *
 * Only a native property type counts: a PHPDoc-only type may hold "123" at runtime, so the cast
 * there still converts. Only a property type that is entirely a subtype of the cast target is
 * reported, so value-changing casts stay silent: `(int)` on `?int` (null -> 0), `(float)` on `int`,
 * `(string)` on `int`. The autofix removes the cast (PHPStan >= 2.3.5) unless a comment is attached
 * inside it, the code is in a trait (another using class may type the property differently), only
 * PHPDoc proves which property is read, the property is not accessible, so that `__get()` answers, or
 * the read may give null: from an undefined variable or from something that may not be an object
 * (`Foo|false`, `?Foo`). Opt-in.
 *
 * @implements Rule<Cast>
 */
final class NoRedundantScalarCastOnTypedPropertyRule implements Rule
{
    public function getNodeType(): string
    {
        return Cast::class;
    }

    /**
     * @param Cast $node
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $targetType = self::castTargetType($node);
        if ($targetType === null) {
            return [];
        }

        $property = self::nativelyTypedProperty($node->expr, $scope, false);
        if ($property === null) {
            return [];
        }

        $propertyType = $property->getNativeType();
        if (!$targetType->isSuperTypeOf($propertyType)->yes()) {
            return [];
        }

        $error = RuleErrorBuilder::message(\sprintf(
            'Redundant (%s) cast: the property is already typed as %s.',
            $targetType->describe(VerbosityLevel::typeOnly()),
            $propertyType->describe(VerbosityLevel::typeOnly())
        ))
            ->identifier('voku.redundantScalarCastOnTypedProperty')
            ->tip('Read the property directly; keep casts for sources without a native scalar type.');

        // replacing the cast would drop a comment attached anywhere inside it
        $commented = (new NodeFinder())->findFirst(
            $node,
            static function (Node $part): bool {
                return $part->getComments() !== [];
            }
        );
        // PHPDoc may name a subclass that makes the property readable, while `__get()` answers for the real object
        $nativeProperty = self::nativelyTypedProperty($node->expr, $scope, true);
        if (
            $commented === null
            && !$scope->isInTrait()
            && $nativeProperty !== null
            && $scope->canReadProperty($nativeProperty)
            && $targetType->isSuperTypeOf($scope->getNativeType($node->expr))->yes()
            && !RuleFixSupport::mayReadUntypedNull($node->expr, $scope)
            && RuleFixSupport::isAvailable()
        ) {
            $error->fixNode($node, static function (Cast $cast): Node\Expr {
                return $cast->expr;
            });
        }

        return [$error->build()];
    }

    private static function castTargetType(Cast $node): ?Type
    {
        if ($node instanceof Cast\Int_) {
            return new IntegerType();
        }
        if ($node instanceof Cast\String_) {
            return new StringType();
        }
        if ($node instanceof Cast\Bool_) {
            return new BooleanType();
        }
        if ($node instanceof Cast\Double) {
            return new FloatType();
        }

        return null;
    }

    private static function nativelyTypedProperty(Node\Expr $value, Scope $scope, bool $nativeReceiver): ?PhpPropertyReflection
    {
        if ($value instanceof PropertyFetch && $value->name instanceof Node\Identifier) {
            $receiverType = $nativeReceiver ? $scope->getNativeType($value->var) : $scope->getType($value->var);
            $classReflections = $receiverType->getObjectClassReflections();
        } elseif (
            $value instanceof StaticPropertyFetch
            && $value->class instanceof Node\Name
            && $value->name instanceof Node\VarLikeIdentifier
        ) {
            $classReflections = $scope->resolveTypeByName($value->class)->getObjectClassReflections();
        } else {
            return null;
        }

        if (\count($classReflections) !== 1) {
            return null;
        }

        $propertyName = $value->name->toString();
        if (!$classReflections[0]->hasNativeProperty($propertyName)) {
            return null;
        }

        $property = $classReflections[0]->getNativeProperty($propertyName);

        return $property->hasNativeType() ? $property : null;
    }
}
