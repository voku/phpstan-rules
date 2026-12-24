<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\BooleanAndNode;
use PHPStan\Node\BooleanOrNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\LineRuleError;
use PHPStan\Type\NeverType;
use PHPStan\Type\Type;
use PHPStan\Type\VerbosityLevel;

/**
 * Collects the findings of every TraitContextRule for every using-class context of a trait.
 *
 * @phpstan-type Position array{int, int}
 * @phpstan-type Finding array{message: string, messageWithoutClassName: string, identifier: null|string, line: int, isHidden: bool}
 * @phpstan-type Constants null|array{string, bool}
 * @phpstan-type Check array{code: list<Position>, condition: list<string>, constants: array<string, Constants>, findings: list<Finding>}
 * @phpstan-type Context array{
 *     trait: string,
 *     class: string,
 *     description: string,
 *     node: string,
 *     position: Position,
 *     isClosure: bool,
 *     reach: int,
 *     checks: list<Check>
 * }
 *
 * @implements Collector<Node, Context>
 */
final class TraitContextComparisonCollector implements Collector
{
    /**
     * The code never runs in the using class, e.g. in `if ($this instanceof Foo) { ... }`.
     */
    public const NOT_REACHED = 0;

    /**
     * The using class is no Foo itself, but a child class may be one.
     */
    public const REACHED_BY_CHILD_CLASS = 1;

    public const REACHED = 2;

    /**
     * One of the last two operands is enough for the result, or it needs both of them.
     */
    public const ONE_OPERAND = 'one';

    public const BOTH_OPERANDS = 'both';

    private const COMPARISONS = [
        Expr\BinaryOp\Equal::class,
        Expr\BinaryOp\NotEqual::class,
        Expr\BinaryOp\Identical::class,
        Expr\BinaryOp\NotIdentical::class,
        Expr\BinaryOp\Greater::class,
        Expr\BinaryOp\GreaterOrEqual::class,
        Expr\BinaryOp\Smaller::class,
        Expr\BinaryOp\SmallerOrEqual::class,
        Expr\BinaryOp\Spaceship::class,
    ];

    /**
     * @var array<int, TraitContextRule<Node>>
     */
    private array $rules;

    /**
     * @var array<class-string, array<int, TraitContextRule<Node>>>
     */
    private array $rulesByNodeClass = [];

    /**
     * @param array<int, TraitContextRule<Node>> $rules
     */
    public function __construct(array $rules)
    {
        $this->rules = $rules;
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return Context|null
     */
    public function processNode(Node $node, Scope $scope)
    {
        if (!$scope->isInTrait()) {
            return null;
        }

        $traitReflection = $scope->getTraitReflection();
        $classReflection = $scope->getClassReflection();
        if ($classReflection === null) {
            return null;
        }

        $rules = $this->rulesByNodeClass[\get_class($node)] ??= \array_filter(
            $this->rules,
            static function (TraitContextRule $rule) use ($node): bool {
                $nodeType = $rule->getNodeType();

                return $node instanceof $nodeType;
            }
        );

        // an expression without a rule only tells who reaches it, e.g. the right operand of `$this instanceof Foo && $foo`
        $reach = self::reach($scope);
        if ($rules === [] && ($reach === self::REACHED || !$node instanceof Expr)) {
            return null;
        }

        $className = $classReflection->getDisplayName(false);

        $checks = [];
        if ($reach !== self::NOT_REACHED) {
            foreach ($rules as $rule) {
                foreach (self::checks($rule, $node, $scope) as [$code, $condition, $constants, $errors, $reportedErrors]) {
                    $reported = [];
                    foreach ($reportedErrors as $error) {
                        $reported[$error->getMessage()] = true;
                    }

                    $findings = [];
                    foreach ($errors as $error) {
                        $findings[] = [
                            'message' => $error->getMessage(),
                            'messageWithoutClassName' => self::withoutClassName($error->getMessage(), $className),
                            'identifier' => $error instanceof IdentifierRuleError ? $error->getIdentifier() : null,
                            'line' => $error instanceof LineRuleError ? $error->getLine() : $node->getStartLine(),
                            'isHidden' => !isset($reported[$error->getMessage()]),
                        ];
                    }

                    $checks[] = [
                        'code' => $code,
                        'condition' => $condition,
                        'constants' => $constants,
                        'findings' => $findings,
                    ];
                }
            }
        }

        return [
            'trait' => $traitReflection->getName(),
            // a file can declare a class twice, e.g. in `if` and in `else`
            'class' => $classReflection->getName() . ':' . $classReflection->getNativeReflection()->getStartLine(),
            'description' => ($classReflection->isAnonymous() ? '' : 'class ') . $className,
            'node' => \get_class($node) . ':' . $node->getStartLine(),
            'position' => self::position($node),
            // the code in a closure can have no `$this` or another one, so it does not tell whether the using class reaches it
            'isClosure' => $node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction,
            'reach' => $reach,
            'checks' => $checks,
        ];
    }

    private static function reach(Scope $scope): int
    {
        $classReflection = $scope->getClassReflection();
        if ($classReflection === null || !$scope->hasVariableType('this')->yes()) {
            return self::REACHED;
        }

        $thisType = $scope->getVariableType('this');
        if ($thisType instanceof NeverType) {
            return self::NOT_REACHED;
        }

        $classNames = $thisType->getObjectClassNames();
        // a closure can be bound to an object of another class
        if ($classNames === [$classReflection->getName()] || !\in_array($classReflection->getName(), $classNames, true)) {
            return self::REACHED;
        }

        foreach ($classNames as $className) {
            if (!$classReflection->is($className)) {
                return self::REACHED_BY_CHILD_CLASS;
            }
        }

        return self::REACHED;
    }

    /**
     * What a rule checks for this node. For `match` and `switch` these are many comparisons, because a using class can have
     * a finding in one arm and another using class in the next one.
     *
     * @param TraitContextRule<Node> $rule
     *
     * @return list<array{
     *     list<Position>,
     *     list<string>,
     *     array<string, Constants>,
     *     array<int, \PHPStan\Rules\RuleError>,
     *     array<int, \PHPStan\Rules\RuleError>
     * }> the code that a using class has to reach, the condition and its constants, all errors and those that no option hides
     */
    private static function checks(TraitContextRule $rule, Node $node, Scope $scope): array
    {
        if (!$rule instanceof TraitContextArmsRule || !($node instanceof Expr\Match_ || $node instanceof Node\Stmt\Switch_)) {
            $condition = self::condition($node);
            $errors = $rule->findErrors($node, $scope, true);
            [$parts, $constants] = $errors === [] ? [[], []] : self::partsAndConstants(self::withoutNot($condition), $scope);

            return [[
                self::reachedCode($condition),
                $parts,
                $constants,
                $errors,
                $errors === [] ? [] : $rule->findErrors($node, $scope),
            ]];
        }

        $checks = [];
        $reported = $rule->findErrorsOfComparisons($node, $scope);
        foreach ($rule->findErrorsOfComparisons($node, $scope, true) as $number => [$comparison, $isArm, $errors]) {
            [$parts, $constants] = $errors === [] ? [[], []] : self::partsAndConstants(self::withoutNot($comparison), $scope);
            if ($errors !== [] && $isArm) {
                \array_push($parts, 'arm', self::BOTH_OPERANDS);
                $constants['arm'] = self::twoConstants($node->cond, $comparison, $node instanceof Expr\Match_, $scope);
            }

            $checks[] = [self::reachedCode($comparison), $parts, $constants, $errors, $reported[$number][2]];
        }

        return $checks;
    }

    private static function condition(Node $node): Node
    {
        if (\get_class($node) === BooleanAndNode::class || \get_class($node) === BooleanOrNode::class) {
            return $node->getOriginalNode();
        }

        return $node instanceof Expr\Ternary ? $node->cond : $node;
    }

    /**
     * `$this instanceof Foo && $this->bar()` only calls bar() in a Foo.
     *
     * @return list<Position>
     */
    private static function reachedCode(Node $condition): array
    {
        $code = [self::position($condition)];
        $condition = self::withoutNot($condition);
        if (self::isAndOrOr($condition)) {
            $code[] = self::position($condition->right);
        }

        return $code;
    }

    /**
     * A finding about `&&` is about a condition that is always false, and one operand is enough for that. So the parts of
     * `self::TYPE === 1 && $this->isFoo()` are the two operands and ONE_OPERAND, and the constants are those of the operands
     * that are always false.
     *
     * @return array{list<string>, array<string, Constants>}
     */
    private static function partsAndConstants(Node $condition, Scope $scope, bool $result = false, bool $isOperand = false): array
    {
        if ($condition instanceof Expr\BooleanNot) {
            return self::partsAndConstants($condition->expr, $scope, !$result, $isOperand);
        }

        if (!self::isAndOrOr($condition)) {
            $part = \implode(':', self::position($condition));
            $isDecisive = !self::hasNoValue($condition, $scope)
                && (!$isOperand || ($condition instanceof Expr && self::isAlways($result, $condition, $scope)));

            return [[$part], $isDecisive ? [$part => self::constantsOfComparison($condition, $scope)] : []];
        }

        [$left, $leftConstants] = self::partsAndConstants($condition->left, $scope, $result, true);
        [$right, $rightConstants] = self::partsAndConstants($condition->right, $scope, $result, true);
        $isAnd = $condition instanceof Expr\BinaryOp\BooleanAnd || $condition instanceof Expr\BinaryOp\LogicalAnd;

        return [
            \array_merge($left, $right, [$isAnd !== $result ? self::ONE_OPERAND : self::BOTH_OPERANDS]),
            $leftConstants + $rightConstants,
        ];
    }

    /**
     * @return Constants
     */
    private static function constantsOfComparison(Node $condition, Scope $scope): ?array
    {
        if (!$condition instanceof Expr\BinaryOp || !\in_array(\get_class($condition), self::COMPARISONS, true)) {
            return null;
        }

        $isStrict = $condition instanceof Expr\BinaryOp\Identical || $condition instanceof Expr\BinaryOp\NotIdentical;

        return self::twoConstants($condition->left, $condition->right, $isStrict, $scope);
    }

    /**
     * In `self::TYPE !== null && self::TYPE === 1` no value is left for the second operand if the constant is null. PHPStan
     * then says that the operand is false, but only the operand before decides that.
     */
    private static function hasNoValue(Node $condition, Scope $scope): bool
    {
        $values = $condition instanceof Expr\BinaryOp ? [$condition->left, $condition->right] : [$condition];
        foreach ($values as $value) {
            if ($value instanceof Expr && $scope->getType($value) instanceof NeverType) {
                return true;
            }
        }

        return false;
    }

    private static function isAlways(bool $value, Expr $condition, Scope $scope): bool
    {
        $type = $scope->getType($condition)->toBoolean();

        return ($value ? $type->isTrue() : $type->isFalse())->yes();
    }

    private static function withoutNot(Node $condition): Node
    {
        while ($condition instanceof Expr\BooleanNot) {
            $condition = $condition->expr;
        }

        return $condition;
    }

    /**
     * @phpstan-assert-if-true Expr\BinaryOp\BooleanAnd|Expr\BinaryOp\BooleanOr|Expr\BinaryOp\LogicalAnd|Expr\BinaryOp\LogicalOr $node
     */
    private static function isAndOrOr(Node $node): bool
    {
        return $node instanceof Expr\BinaryOp\BooleanAnd
            || $node instanceof Expr\BinaryOp\BooleanOr
            || $node instanceof Expr\BinaryOp\LogicalAnd
            || $node instanceof Expr\BinaryOp\LogicalOr;
    }

    /**
     * Two constants and whether they are equal, or null if at least one side is no constant. They are not taken from the
     * message, because PHPStan shortens long constants there. As a hash, because the worker processes of PHPStan send this
     * as JSON without the bytes that are not valid UTF-8.
     *
     * @return Constants
     */
    private static function twoConstants(Expr $left, Expr $right, bool $isStrict, Scope $scope): ?array
    {
        $leftType = $scope->getType($left);
        $rightType = $scope->getType($right);
        $leftValue = self::constantValue($leftType);
        $rightValue = self::constantValue($rightType);
        // the result of `Foo::Bar == 1` does not depend on the enum case, but on the types
        if ($leftValue === null || $rightValue === null || !$leftType->isEnum()->equals($rightType->isEnum())) {
            return null;
        }

        $comparison = $isStrict ? new Expr\BinaryOp\Identical($left, $right) : new Expr\BinaryOp\Equal($left, $right);

        return [\md5($leftValue . ' ' . $rightValue), self::isAlways(true, $comparison, $scope)];
    }

    private static function constantValue(Type $type): ?string
    {
        if (
            ($type->isConstantScalarValue()->yes() && \count($type->getConstantScalarTypes()) === 1)
            || ($type->isEnum()->yes() && \count($type->getEnumCases()) === 1)
        ) {
            return $type->describe(VerbosityLevel::precise());
        }

        $constantArrays = $type->getConstantArrays();
        if (\count($constantArrays) !== 1 || !$type->isArray()->yes() || $constantArrays[0]->getOptionalKeys() !== []) {
            return null;
        }

        foreach ($constantArrays[0]->getValueTypes() as $valueType) {
            if (self::constantValue($valueType) === null) {
                return null;
            }
        }

        return $type->describe(VerbosityLevel::precise());
    }

    /**
     * @return Position
     */
    private static function position(Node $node): array
    {
        return [(int) $node->getAttribute('startFilePos', -1), (int) $node->getAttribute('endFilePos', -1)];
    }

    /**
     * Only used to recognize findings that differ in nothing but the name of the using class, never shown.
     */
    private static function withoutClassName(string $message, string $className): string
    {
        $className = \preg_quote($className, '~');

        return (string) \preg_replace(
            ['~(\$this|static)\([^()]*\)~', '~(?<![\w\\\\])' . $className . '(?![\w\\\\])~'],
            ['$1', 'self'],
            $message
        );
    }
}
