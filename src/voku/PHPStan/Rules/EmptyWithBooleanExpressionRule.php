<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports `empty($a && $b)` / `empty($a || $b)`.
 *
 * empty() then only checks the boolean result of the whole expression; what was meant is almost
 * always `empty($a) && empty($b)` (or similar). Opt-in.
 *
 * @implements Rule<Node\Expr\Empty_>
 */
final class EmptyWithBooleanExpressionRule implements Rule
{
    public function getNodeType(): string
    {
        return Node\Expr\Empty_::class;
    }

    /**
     * @param Node\Expr\Empty_ $node
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (
            !$node->expr instanceof Node\Expr\BinaryOp\BooleanAnd
            && !$node->expr instanceof Node\Expr\BinaryOp\BooleanOr
        ) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'empty() wraps a && / || expression and only checks its boolean result: this is probably a typo, e.g. empty($a) && empty($b) was meant.'
            )->identifier('voku.emptyWithBooleanExpression')->line($node->getStartLine())->build(),
        ];
    }
}
