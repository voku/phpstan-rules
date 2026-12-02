<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Cast\Int_;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

/**
 * Reports `(int) $value` / `intval($value)` when `$value` is a float: the fractional digits are
 * silently truncated (`(int) 2.9 === 2`).
 *
 * Deliberately narrow: only a type that is float on every non-null branch is reported, so unions such
 * as `int|float` or `float|string` stay silent. `round()`, `floor()` and `ceil()` around the value
 * already express intentional rounding and are not reported. Opt-in.
 *
 * @implements Rule<Expr>
 */
final class NoLossyFloatToIntRule implements Rule
{
    /**
     * @var ReflectionProvider
     */
    private $reflectionProvider;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->reflectionProvider = $reflectionProvider;
    }

    public function getNodeType(): string
    {
        return Expr::class;
    }

    /**
     * @param Expr $node
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof Int_) {
            $value = $node->expr;
        } elseif ($node instanceof FuncCall && $this->isIntvalCall($node, $scope)) {
            $value = $this->firstArgument($node);
        } else {
            return [];
        }

        if ($value === null || self::isExplicitRounding($value) || !self::isDefinitelyFloat($scope->getType($value))) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Lossy float-to-int conversion: the fractional digits are truncated.')
                ->identifier('voku.lossyFloatToInt')
                ->tip('Keep the float, or make the rounding explicit with round(), floor() or ceil().')
                ->build(),
        ];
    }

    private function isIntvalCall(FuncCall $node, Scope $scope): bool
    {
        return $node->name instanceof Node\Name
            && !$node->isFirstClassCallable()
            && $this->reflectionProvider->hasFunction($node->name, $scope)
            && \strtolower($this->reflectionProvider->getFunction($node->name, $scope)->getName()) === 'intval';
    }

    private function firstArgument(FuncCall $node): ?Expr
    {
        foreach ($node->getArgs() as $index => $argument) {
            if (
                ($argument->name !== null && $argument->name->toString() === 'value')
                || ($argument->name === null && $index === 0)
            ) {
                return $argument->value;
            }
        }

        return null;
    }

    private static function isExplicitRounding(Expr $value): bool
    {
        return $value instanceof FuncCall
            && $value->name instanceof Node\Name
            && \in_array(\strtolower($value->name->getLast()), ['round', 'floor', 'ceil'], true);
    }

    /**
     * Only a type that is float on every non-null branch proves a fractional source.
     */
    private static function isDefinitelyFloat(Type $type): bool
    {
        $parts = TypeUtils::flattenTypes(TypeCombinator::removeNull($type));
        foreach ($parts as $part) {
            if (!$part->isFloat()->yes()) {
                return false;
            }
        }

        return $parts !== [];
    }
}
