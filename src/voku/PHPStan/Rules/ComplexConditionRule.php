<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports a condition with too many logical operators, e.g. `if ($a && $b && ($c || $d) && $e)`.
 *
 * Every `&&`, `||`, `and`, `or` and `xor` in the condition of `if`, `elseif`, `while`, `do-while`, `for` and the
 * ternary operator counts, but not the code in a closure, an arrow function or an anonymous class. Opt-in.
 *
 * @implements Rule<Node>
 */
final class ComplexConditionRule implements Rule
{
    private const LOGICAL_OPERATORS = [
        Expr\BinaryOp\BooleanAnd::class,
        Expr\BinaryOp\BooleanOr::class,
        Expr\BinaryOp\LogicalAnd::class,
        Expr\BinaryOp\LogicalOr::class,
        Expr\BinaryOp\LogicalXor::class,
    ];

    /**
     * @var int
     */
    private $maxLogicalOperators;

    public function __construct(int $maxLogicalOperators = 3)
    {
        $this->maxLogicalOperators = $maxLogicalOperators;
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];

        foreach ($this->conditions($node) as $condition) {
            $logicalOperators = $this->countLogicalOperators($condition);

            if ($logicalOperators <= $this->maxLogicalOperators) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(\sprintf(
                'Condition has %d logical operators, but at most %d are allowed. Give parts of it a name, e.g. with a variable or a method.',
                $logicalOperators,
                $this->maxLogicalOperators
            ))->identifier('voku.complexCondition')->line($condition->getStartLine())->build();
        }

        return $errors;
    }

    /**
     * @return array<Expr>
     */
    private function conditions(Node $node): array
    {
        if ($node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_) {
            return [$node->cond];
        }

        if ($node instanceof Stmt\While_ || $node instanceof Stmt\Do_) {
            return [$node->cond];
        }

        if ($node instanceof Expr\Ternary) {
            return [$node->cond];
        }

        // "for" can have several conditions, separated by a comma
        return $node instanceof Stmt\For_ ? $node->cond : [];
    }

    private function countLogicalOperators(Node $node): int
    {
        // the code in a closure, an arrow function or an anonymous class is not a part of the condition
        if ($node instanceof Node\FunctionLike || $node instanceof Stmt\ClassLike) {
            return 0;
        }

        $count = \in_array(\get_class($node), self::LOGICAL_OPERATORS, true) ? 1 : 0;

        foreach ($node->getSubNodeNames() as $name) {
            $children = $node->{$name};

            foreach (\is_array($children) ? $children : [$children] as $child) {
                if ($child instanceof Node) {
                    $count += $this->countLogicalOperators($child);
                }
            }
        }

        return $count;
    }
}
