<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Scalar\MagicConst;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\GeneralizePrecision;
use PHPStan\Type\VerbosityLevel;

final class IfConditionHelper
{
    /**
     * @param \PhpParser\Node\Expr $cond
     * @param array<int, class-string> $classesNotInIfConditions
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public static function processBooleanNodeHelper(
        Node  $cond,
        Scope $scope,
        array $classesNotInIfConditions,
        Node  $origNode,
        ?ReflectionProvider $reflectionProvider = null,
        bool $checkForAssignments = false,
        bool $checkYodaConditions = false
    ): array
    {
        // init
        $errors = [];

        // ignore mixed types
        $condType = $scope->getType($cond);
        if ($condType instanceof \PHPStan\Type\MixedType) {
            return [];
        }

        if (
            // a pipe is a call: only its result is the condition, its operands are not compared
            $cond instanceof BinaryOp\Pipe
            ||
            (
                !property_exists($cond, 'left')
                &&
                !property_exists($cond, 'right')
            )
        ) {
            $errors = self::processNodeHelper(
                $condType,
                null,
                $origNode,
                $errors,
                $classesNotInIfConditions,
                $origNode
            );

            return $errors;
        }

        if (property_exists($cond, 'left')) {
            $leftType = $scope->getType($cond->left);
        } else {
            $leftType = null;
        }

        if (property_exists($cond, 'right')) {
            $rightType = $scope->getType($cond->right);
        } else {
            $rightType = null;
        }

        // left <-> right
        $errors = self::processNodeHelper(
            $leftType,
            $rightType,
            $cond,
            $errors,
            $classesNotInIfConditions,
            $origNode,
            $reflectionProvider,
            $checkForAssignments,
            $checkYodaConditions
        );
        // right <-> left
        $errors = self::processNodeHelper(
            $rightType,
            $leftType,
            $cond,
            $errors,
            $classesNotInIfConditions,
            $origNode,
            $reflectionProvider,
            false,
            false
        );

        return $errors;
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param \PhpParser\Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     * @param array<int, class-string> $classesNotInIfConditions
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public static function processNodeHelper(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               $errors,
        array               $classesNotInIfConditions,
        Node                $origNode,
        ?ReflectionProvider $reflectionProvider = null,
        bool                $checkForAssignments = false,
        bool                $checkYodaConditions = false,
        ?Scope              $scope = null
    ): array
    {
        static $nodeFinder = null;
        if ($nodeFinder === null) {
            $nodeFinder = new NodeFinder();
        }

        // DEBUG
        //var_dump(get_class($type_1), get_class($cond), get_class($type_2));

        // -----------------------------------------------------------------------------------------

        self::processNonTypeChecks($cond, $errors, $origNode, $nodeFinder, $checkForAssignments, $checkYodaConditions);

        // -----------------------------------------------------------------------------------------

        // `match` and `switch` compare the array with an arm, which only checks its truth value for `$array == $boolOrNull`
        if (
            !$origNode instanceof Node\Expr\Match_
            && (!$origNode instanceof Node\Stmt\Switch_ || self::isBooleanOrNull($type_2))
        ) {
            self::processCheckOnArray($type_1, $type_2, $cond, $errors, $origNode, $scope);
        }

        // -----------------------------------------------------------------------------------------

        self::processObjectMethodUsageForComparison($type_1, $cond, $errors, $classesNotInIfConditions, $origNode);

        // -----------------------------------------------------------------------------------------

        self::processEqualRules($type_1, $type_2, $cond, $errors, $origNode);

        // -----------------------------------------------------------------------------------------

        self::processNotEqualRules($type_1, $type_2, $cond, $errors, $origNode);

        // -----------------------------------------------------------------------------------------

        self::processBooleanComparison($type_1, $type_2, $cond, $errors, $origNode);

        // -----------------------------------------------------------------------------------------

        self::processObjectComparison($type_1, $type_2, $cond, $errors, $origNode, $reflectionProvider);

        // -----------------------------------------------------------------------------------------

        self::processNonEmptyStrings($type_1, $type_2, $cond, $errors, $origNode);

        // -----------------------------------------------------------------------------------------

        self::processInsaneComparison($type_1, $type_2, $cond, $errors, $origNode);

        // -----------------------------------------------------------------------------------------

        return self::deduplicateErrors($errors);
    }

    /**
     * The object checks for every comparison in an arm of `match` or `switch`.
     *
     * @param array<int, class-string> $classesNotInIfConditions
     *
     * @return list<array{BinaryOp, array<int, \PHPStan\Rules\RuleError>}>
     */
    public static function nestedObjectComparisons(
        Node                $cond,
        Scope               $scope,
        array               $classesNotInIfConditions,
        Node                $origNode,
        ?ReflectionProvider $reflectionProvider = null
    ): array
    {
        static $nodeFinder = null;
        if ($nodeFinder === null) {
            $nodeFinder = new NodeFinder();
        }

        $comparisons = [];

        /** @var array<int, BinaryOp> $binaryOps */
        $binaryOps = $nodeFinder->findInstanceOf($cond, BinaryOp::class);

        foreach ($binaryOps as $binaryOp) {
            $errors = [];
            $leftType = $scope->getType($binaryOp->left);
            $rightType = $scope->getType($binaryOp->right);

            if (
                $binaryOp instanceof \PhpParser\Node\Expr\BinaryOp\BooleanAnd
                ||
                $binaryOp instanceof \PhpParser\Node\Expr\BinaryOp\BooleanOr
                ||
                self::isWordOperator($binaryOp)
            ) {
                self::processObjectMethodUsageForComparison($leftType, $binaryOp, $errors, $classesNotInIfConditions, $origNode);
                self::processObjectMethodUsageForComparison($rightType, $binaryOp, $errors, $classesNotInIfConditions, $origNode);
            } elseif (
                !$binaryOp instanceof \PhpParser\Node\Expr\BinaryOp\Coalesce
                &&
                !$binaryOp instanceof \PhpParser\Node\Expr\BinaryOp\Concat
                &&
                !$binaryOp instanceof BinaryOp\Pipe
            ) {
                self::processObjectComparison($leftType, $rightType, $binaryOp, $errors, $origNode, $reflectionProvider);
                self::processObjectComparison($rightType, $leftType, $binaryOp, $errors, $origNode, $reflectionProvider);
            }

            $comparisons[] = [$binaryOp, $errors];
        }

        return $comparisons;
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processEqualRules(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node                $origNode
    ): void
    {
        if (!$cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal) {
            return;
        }

        if (
            self::hasConstantStringValue($type_1, '')
            &&
            (
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\IntegerType::class)
                ||
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\FloatType::class)
            )
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Please do not use empty-string check for numeric values. e.g. `0 == \'\'` is not working with >= PHP 8.', $cond->getAttribute('startLine'));
        }

        if (
            $type_1
            &&
            $type_1->isConstantScalarValue()->yes()
            &&
            $type_2
            &&
            $type_2->accepts($type_1, true)->no()
            &&
            !self::hasDeterministicConstantArrayLooseComparison($type_2, $type_1)
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Condition between %s and %s are falsy, please do not mix types.', $type_1->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );
        }

        self::processConstantArrayLooseComparison($type_1, $type_2, $cond, $errors, $origNode);
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processNotEqualRules(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node                $origNode
    ): void
    {
        if (!$cond instanceof \PhpParser\Node\Expr\BinaryOp\NotEqual) {
            return;
        }

        if (
            self::hasConstantStringValue($type_1, '')
            &&
            (
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\IntegerType::class)
                ||
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\FloatType::class)
            )
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Please do not use empty-string check for numeric values. e.g. `0 != \'\'` is not working with >= PHP 8.', $cond->getAttribute('startLine'));
        }

        if (
            self::hasConstantStringValue($type_1, '')
            &&
            $type_2
            &&
            $type_2->isString()->yes()
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Please do not use double negative string conditions. e.g. `(string)$foo != \'\'` is the same as `(string)$foo`.', $cond->getAttribute('startLine'));
        }

        if (
            (
                self::hasConstantStringValue($type_1, '')
                ||
                self::hasConstantScalarValue($type_1, 0)
                ||
                self::hasConstantScalarValue($type_1, false)
            )
            &&
            self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\IntegerType::class, false)
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Please do not use double negative integer conditions. e.g. `(int)$foo != 0` is the same as `(int)$foo`.', $cond->getAttribute('startLine'));
        }

        if (
            !self::isArm($origNode)
            &&
            (
                self::hasConstantStringValue($type_1, '')
                ||
                self::hasConstantScalarValue($type_1, 0)
                ||
                self::hasConstantScalarValue($type_1, false)
            )
            &&
            self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\BooleanType::class)
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Please do not use double negative boolean conditions. e.g. `(bool)$foo != false` is the same as `(bool)$foo`.', $cond->getAttribute('startLine'));
        }

        // NULL checks are difficult and maybe unexpected, so that we should use strict check here
        // https://3v4l.org/a4VdC
        if (
            self::hasConstantScalarValue($type_1, null)
            &&
            $type_2
            &&
            $type_2->isInteger()->yes()
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Please do not use double negative null conditions. Use "!==" instead if needed.', $cond->getAttribute('startLine'));
        }

        if (
            $type_1
            &&
            $type_1->isConstantScalarValue()->yes()
            &&
            $type_2
            &&
            $type_2->accepts($type_1, true)->no()
            &&
            !self::hasDeterministicConstantArrayLooseComparison($type_2, $type_1)
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Condition between %s and %s are falsy, please do not mix types.', $type_1->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );
        }

        self::processConstantArrayLooseComparison($type_1, $type_2, $cond, $errors, $origNode);
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processBooleanComparison(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node                $origNode
    ): void
    {
        if (!$type_1 || self::isWordOperator($cond) || self::isCoalesceOfTheOperands($cond, $origNode)) {
            return;
        }

        if (!$type_1->isBoolean()->yes()) {
            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal
            ||
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Identical
        ) {
            if ($type_2 && $type_2->isArray()->yes()) {
                if ($type_2->isIterableAtLeastOnce()->yes()) {
                    $errors[] = self::buildErrorMessage($origNode, 'Do not compare boolean and non-empty-array.', $cond->getAttribute('startLine'));
                } elseif ($type_1->isFalse()->yes()) {
                    $errors[] = self::buildErrorMessage($origNode, 'Use a function e.g. `count($foo) === 0` instead of `$foo == false`.', $cond->getAttribute('startLine'));
                } else {
                    $errors[] = self::buildErrorMessage($origNode, 'Use a function e.g. `count($foo) > 0` instead of `$foo == true`.', $cond->getAttribute('startLine'));
                }
            }
        }

        if ($type_2 instanceof \PHPStan\Type\Constant\ConstantIntegerType) {
            $errors[] = self::buildErrorMessage($origNode, 'Do not compare boolean and integer.', $cond->getAttribute('startLine'));
        }

        if (self::extractSingleConstantStringType($type_2) !== null) {
            $errors[] = self::buildErrorMessage($origNode, 'Do not compare boolean and string.', $cond->getAttribute('startLine'));
        }
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processObjectComparison(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node                $origNode,
        ?ReflectionProvider $reflectionProvider = null
    ): void
    {
        $origNodeClass = \get_class($origNode);

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Identical
            ||
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\NotIdentical
            ||
            self::isCoalesceOfTheOperands($cond, $origNode)
            ||
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\BooleanAnd
            ||
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\BooleanOr
            ||
            self::isWordOperator($cond)
            ||
            $origNodeClass === \PHPStan\Node\BooleanAndNode::class
            ||
            $origNodeClass === \PHPStan\Node\BooleanOrNode::class
        ) {
            return;
        }

        if (!$type_1 || !$type_2) {
            return;
        }

        if (!self::isObjectOrNullType($type_1)) {
            return;
        }

        if ($type_1->isNull()->yes()) {
            return;
        }

        if ($type_1->accepts($type_2, true)->yes()) {
            return;
        }

        // Enums are singleton values; comparing them via match (which uses ===) is always valid.
        // Only skip when no explicit binary operator is involved (e.g. match arm conditions),
        // so that invalid ordering comparisons like $enum1 > $enum2 are still reported.
        if (
            $type_1->isEnum()->yes()
            &&
            $type_2->isEnum()->yes()
            &&
            (
                !($cond instanceof BinaryOp)
                ||
                $cond instanceof BinaryOp\Coalesce // one of two values, only checked as an arm
                ||
                $cond instanceof BinaryOp\Pipe // a call that returns an enum
            )
        ) {
            return;
        }

        $errorFound = false;
        if (
            (
                $cond instanceof \PhpParser\Node\Expr\BinaryOp\Concat
                ||
                $cond instanceof \PhpParser\Node\Expr\AssignOp\Concat
            )
            &&
            $reflectionProvider
        ) {
            $referencedClasses = $type_1->getObjectClassNames();

            foreach ($referencedClasses as $referencedClass) {
                try {
                    $classReflection = $reflectionProvider->getClass($referencedClass);
                    $classReflection->getNativeMethod('__toString');

                    $errors[] = self::buildErrorMessage(
                        $origNode,
                        sprintf('Do not cast objects magically, please use `__toString` here, %s and %s found.', $type_1->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                        $cond->getAttribute('startLine')
                    );

                    $errorFound = true;
                } catch (\PHPStan\Broker\ClassNotFoundException $e) {
                    // Other rules will notify if the class is not found
                } catch (\PHPStan\Reflection\MissingMethodFromReflectionException $e) {
                    // Other rules will notify if the method is not found
                }
            }
        }

        if ($errorFound === false) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Do not compare objects directly, %s and %s found.', $type_1->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );
        }
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processNonEmptyStrings(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node                $origNode
    ): void
    {
        if (
            !(
                self::hasConstantStringValue($type_1, '')
                &&
                $type_2
                &&
                $type_2->isNonEmptyString()->yes()
            )
        ) {
            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\NotEqual
            ||
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\NotIdentical
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Non-empty string is never empty.', $cond->getAttribute('startLine'));
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal
            ||
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Identical
        ) {
            $errors[] = self::buildErrorMessage($origNode, 'Non-empty string is always non-empty.', $cond->getAttribute('startLine'));
        }
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processInsaneComparison(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node                $origNode
    ): void
    {
        $type_1ConstantScalar = self::extractSingleConstantScalarType($type_1);
        $type_2ConstantScalar = self::extractSingleConstantScalarType($type_2);
        $type_1ConstantString = self::extractSingleConstantStringType($type_1);

        if (
            $type_1
            &&
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\BooleanAnd
            &&
            $type_2ConstantScalar !== null
            &&
            !$type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Condition between %s and %s are always false.', $type_1->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );
        }

        if (
            !$cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal
            &&
            !$cond instanceof \PhpParser\Node\Expr\BinaryOp\NotEqual
            &&
            !$cond instanceof \PhpParser\Node\Expr\BinaryOp\Identical
            &&
            !$cond instanceof \PhpParser\Node\Expr\BinaryOp\NotIdentical
        ) {
            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() != $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() === $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\NotEqual
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() == $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\NotEqual
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() != $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Identical
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() !== $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Identical
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() === $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\NotIdentical
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() === $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\NotIdentical
            &&
            $type_1ConstantScalar !== null
            &&
            $type_2ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() !== $type_2ConstantScalar->getValue()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2ConstantScalar->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $type_1ConstantString !== null
            &&
            $type_1ConstantString->isNumericString()->yes()
            &&
            (float) $type_1ConstantString->getValue() === 0.0
            &&
            $type_2
            &&
            self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\Constant\ConstantIntegerType::class, false)
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Possible insane comparison between %s and %s.', $type_1ConstantString->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $type_1ConstantString !== null
            &&
            $type_1ConstantString->isNumericString()->no()
            &&
            $type_2
            &&
            (
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\IntegerType::class, false)
                ||
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\FloatType::class, false)
            )
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Possible insane comparison between %s and %s.', $type_1ConstantString->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            (
                $type_1ConstantScalar !== null
                &&
                $type_1ConstantScalar->getValue() !== null
                &&
                \filter_var($type_1ConstantScalar->getValue(), \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE) === null
                &&
                $type_2
                &&
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\BooleanType::class, false)
            )
            ||
            (
                $type_1ConstantScalar !== null
                &&
                $type_1ConstantScalar->getValue() !== null
                &&
                \filter_var($type_1ConstantScalar->getValue(), \FILTER_VALIDATE_INT, \FILTER_NULL_ON_FAILURE) === null
                &&
                $type_2
                &&
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\IntegerType::class, false)
            )
            ||
            (
                $type_1ConstantScalar !== null
                &&
                $type_1ConstantScalar->getValue() !== null
                &&
                \filter_var($type_1ConstantScalar->getValue(), \FILTER_VALIDATE_FLOAT, \FILTER_NULL_ON_FAILURE) === null
                &&
                $type_2
                &&
                self::isPhpStanTypeMaybeWithUnionNullable($type_2, \PHPStan\Type\FloatType::class, false)
            )
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Possible insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );

            return;
        }

        if (
            $type_1ConstantScalar !== null
            &&
            $type_1ConstantScalar->getValue() === null
            &&
            $type_2
            &&
            !($type_2 instanceof \PHPStan\Type\MixedType)
            &&
            $type_2->isSuperTypeOf(new \PHPStan\Type\NullType())->no()
        ) {
            $errors[] = self::buildErrorMessage(
                $origNode,
                sprintf('Possible insane comparison between %s and %s.', $type_1ConstantScalar->describe(VerbosityLevel::value()), $type_2->describe(VerbosityLevel::value())),
                $cond->getAttribute('startLine')
            );
        }

    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processCheckOnArray(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node $origNode,
        ?Scope $scope
    ): void
    {
        if (
            $cond instanceof \PhpParser\Node\Expr\Ternary
            ||
            $cond instanceof \PhpParser\Node\Expr\BinaryOp
            ||
            $cond instanceof \PhpParser\Node\Expr\AssignOp
        ) {
            return;
        }

        // A fix must only be offered when the complete inferred type is an array.
        // The existing diagnostics intentionally also inspect array members of unions.
        // count() throws a TypeError for null, so neither PHPDoc alone nor one using class of a trait
        // is proof enough.
        $variable = $cond instanceof Node\Expr\BooleanNot ? $cond->expr : $cond;
        $fixableArray = $scope !== null
            && $variable instanceof Node\Expr\Variable
            && \is_string($variable->name)
            && $scope->hasVariableType($variable->name)->yes()
            // undefined without an active session or after a failed connection, although PHPStan types them as arrays
            && !\in_array($variable->name, ['_SESSION', 'http_response_header'], true)
            && $cond->getComments() === []
            && $variable->getComments() === []
            && $type_1 !== null
            && !($type_1 instanceof \PHPStan\Type\UnionType)
            && $type_1->isArray()->yes()
            && !$type_1->isIterableAtLeastOnce()->yes()
            && !$scope->isInTrait()
            && $scope->getNativeType($variable)->isArray()->yes();

        if ($type_1 instanceof \PHPStan\Type\UnionType) {
            $type_1 = $type_1->generalize(\PHPStan\Type\GeneralizePrecision::lessSpecific());
        }

        if ($type_1 === null) {
            return;
        }

        $arrayTypes = $type_1->getArrays();
        if ($arrayTypes !== []) {
            foreach ($arrayTypes as $type_1_inner) {
                $errors = self::checkOnArrayInner($type_1_inner, $type_2, $origNode, $cond, $errors, $fixableArray);
            }

            return;
        }

        $errors = self::checkOnArrayInner($type_1, $type_2, $origNode, $cond, $errors, $fixableArray);
    }

    /**
     * @param Node                                 $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processNonTypeChecks(
        Node                $cond,
        array               &$errors,
        Node                $origNode,
        NodeFinder          $nodeFinder,
        bool                $checkForAssignments,
        bool                $checkYodaConditions
    ): void
    {
        if (
            $cond instanceof \PhpParser\Node\Expr\BinaryOp\Concat
            ||
            $cond instanceof \PhpParser\Node\Expr\AssignOp\Concat
        ) {
            return;
        }

        if ($checkForAssignments) {
            $assignNode = $nodeFinder->findFirstInstanceOf($cond, Assign::class);
            if ($assignNode instanceof Assign) {
                $errors[] = self::buildErrorMessage($origNode, 'Assignment is not allowed here.', $assignNode->getAttribute('startLine'));
            }
        }

        if (
            $checkYodaConditions
            &&
            (
                $cond instanceof \PhpParser\Node\Expr\BinaryOp\Greater
                ||
                $cond instanceof \PhpParser\Node\Expr\BinaryOp\GreaterOrEqual
                ||
                $cond instanceof \PhpParser\Node\Expr\BinaryOp\Smaller
                ||
                $cond instanceof \PhpParser\Node\Expr\BinaryOp\SmallerOrEqual
                ||
                $cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal
                ||
                $cond instanceof \PhpParser\Node\Expr\BinaryOp\Identical
            )
        ) {

            $nodes = $nodeFinder->findInstanceOf($cond, BinaryOp::class);

            foreach ($nodes as $expr) {
                /** @var BinaryOp $expr */
                if (
                    $expr->left instanceof MagicConst
                    ||
                    $expr instanceof \PhpParser\Node\Expr\BinaryOp\Concat
                    ||
                    $expr instanceof BinaryOp\Pipe
                    ||
                    self::isWordOperator($expr)
                ) {
                    continue;
                }

                if (
                    $expr->right instanceof Node\Expr\Variable
                    &&
                    (
                        $expr->left instanceof ConstFetch  // ConstFetch: true, false, null
                        ||
                        $expr->left instanceof Node\Scalar // Scalar: string, bool, int, etc.
                    )
                ) {
                    $errors[] = self::buildErrorMessage($origNode, 'Yoda condition is not allowed here.', $expr->getAttribute('startLine'));
                }
            }
        }
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     * @param array<int, class-string> $classesNotInIfConditions
     */
    private static function processObjectMethodUsageForComparison(
        ?\PHPStan\Type\Type $type_1,
        Node                $cond,
        array               &$errors,
        array               $classesNotInIfConditions,
        Node                $origNode
    ): void
    {
        if ($cond instanceof \PhpParser\Node\Expr\BinaryOp\Coalesce && !self::isArm($origNode)) {
            return;
        }

        foreach ($classesNotInIfConditions as $classesNotInIfCondition) {
            $objectType = self::getObjectType($type_1);
            if (
                $objectType !== null
                &&
                \is_a($objectType->getClassName(), $classesNotInIfCondition, true)
            ) {
                $errors[] = self::buildErrorMessage($origNode, 'Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.', $cond->getAttribute('startLine'));
            }
        }
    }

    /**
     * @param class-string<\PHPStan\Type\Type> $typeClassName
     */
    public static function isPhpStanTypeMaybeWithUnionNullable(
        ?\PHPStan\Type\Type $type,
        $typeClassName,
        bool $useGeneralizeLessSpecific = true
    ): bool
    {
        if ($type === null) {
            return false;
        }

        if ($useGeneralizeLessSpecific) {
            $type = $type->generalize(GeneralizePrecision::lessSpecific());
        }

        if (
            $type instanceof $typeClassName
            ||
            (
                $type instanceof \PHPStan\Type\UnionType
                &&
                \count($type->getTypes()) === 2
                &&
                (
                    (
                        $type->getTypes()[0] instanceof $typeClassName
                        &&
                        self::isNullType($type->getTypes()[1])
                    )
                    ||
                    (
                        self::isNullType($type->getTypes()[0])
                        &&
                        $type->getTypes()[1] instanceof $typeClassName
                    )
                )
            )
        ) {
            return true;
        }

        return false;
    }

    private static function isObjectOrNullType(?\PHPStan\Type\Type $type): bool
    {
        if (
            self::getObjectType($type) !== null
            ||
            $type instanceof \PHPStan\Type\StaticType
            ||
            self::isNullType($type)
        ) {
            return true;
        }

        if (!$type instanceof \PHPStan\Type\UnionType) {
            return false;
        }

        $return = true;
        foreach ($type->getTypes() as $typeFromUnion) {
            $return = self::isObjectOrNullType($typeFromUnion);
            if (!$return) {
                break;
            }
        }

        return $return;
    }

    public static function hasConstantStringValue(?\PHPStan\Type\Type $type, string $value): bool
    {
        $constantStringType = self::extractSingleConstantStringType($type);

        return $constantStringType !== null && $constantStringType->getValue() === $value;
    }

    /**
     * @param scalar|null $value
     */
    public static function hasConstantScalarValue(?\PHPStan\Type\Type $type, $value): bool
    {
        $constantScalarType = self::extractSingleConstantScalarType($type);

        return $constantScalarType !== null && $constantScalarType->getValue() === $value;
    }

    private static function getObjectType(?\PHPStan\Type\Type $type): ?\PHPStan\Type\ObjectType
    {
        $objectTypeClassName = \PHPStan\Type\ObjectType::class;
        if ($type instanceof $objectTypeClassName) {
            return $type;
        }

        return null;
    }

    private static function isNullType(?\PHPStan\Type\Type $type): bool
    {
        $nullTypeClassName = \PHPStan\Type\NullType::class;

        return $type instanceof $nullTypeClassName;
    }

    private static function isBooleanOrNull(?\PHPStan\Type\Type $type): bool
    {
        return $type !== null
            && (new \PHPStan\Type\UnionType([new \PHPStan\Type\BooleanType(), new \PHPStan\Type\NullType()]))->isSuperTypeOf($type)->yes();
    }

    private static function extractSingleConstantStringType(?\PHPStan\Type\Type $type): ?\PHPStan\Type\Constant\ConstantStringType
    {
        if ($type === null) {
            return null;
        }

        $constantStrings = $type->getConstantStrings();
        if (\count($constantStrings) !== 1) {
            return null;
        }

        return $constantStrings[0];
    }

    private static function extractSingleConstantScalarType(?\PHPStan\Type\Type $type): ?\PHPStan\Type\ConstantScalarType
    {
        if ($type === null || !$type->isConstantScalarValue()->yes()) {
            return null;
        }

        $constantScalarTypes = $type->getConstantScalarTypes();
        if (\count($constantScalarTypes) !== 1) {
            return null;
        }

        return $constantScalarTypes[0];
    }

    private static function extractSingleConstantArrayType(?\PHPStan\Type\Type $type): ?\PHPStan\Type\Constant\ConstantArrayType
    {
        if ($type === null) {
            return null;
        }

        $constantArrayTypes = $type->getConstantArrays();
        if (\count($constantArrayTypes) !== 1) {
            return null;
        }

        return $constantArrayTypes[0];
    }

    /**
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     */
    private static function processConstantArrayLooseComparison(
        ?\PHPStan\Type\Type $type_1,
        ?\PHPStan\Type\Type $type_2,
        Node                $cond,
        array               &$errors,
        Node                $origNode
    ): void
    {
        if (
            !$cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal
            &&
            !$cond instanceof \PhpParser\Node\Expr\BinaryOp\NotEqual
        ) {
            return;
        }

        // `match` compares with `===`, so nothing here is loosely equal
        if ($origNode instanceof Node\Expr\Match_) {
            return;
        }

        // `switch` compares with `==`, also if the arm itself contains `!=`
        $isEqual = $cond instanceof \PhpParser\Node\Expr\BinaryOp\Equal || $origNode instanceof Node\Stmt\Switch_;

        $type_1ConstantArray = self::extractSingleConstantArrayType($type_1);
        if ($type_1 === null || $type_1ConstantArray === null) {
            return;
        }

        $equalResult = self::getLooseEqualResultForConstantArray($type_1, $type_2);
        if ($equalResult === null) {
            return;
        }

        $errors[] = self::buildErrorMessage(
            $origNode,
            self::isDeterministicConstantArrayLooseBoolOrNullComparison($type_2)
                ? self::buildDeterministicConstantArrayLooseBoolOrNullComparisonMessage(
                    $type_1ConstantArray,
                    $type_2,
                    $isEqual,
                    $equalResult
                )
                : sprintf(
                    'Condition between %s and %s is always %s, please do not mix types.',
                    $type_1ConstantArray->describe(VerbosityLevel::value()),
                    $type_2 !== null ? $type_2->describe(VerbosityLevel::value()) : 'null',
                    $isEqual
                        ? ($equalResult ? 'true' : 'false')
                        : ($equalResult ? 'false' : 'true')
                ),
            $cond->getAttribute('startLine')
        );
    }

    private static function hasDeterministicConstantArrayLooseComparison(
        ?\PHPStan\Type\Type $arrayType,
        ?\PHPStan\Type\Type $otherType
    ): bool
    {
        if (
            $arrayType === null
            ||
            self::extractSingleConstantArrayType($arrayType) === null
            ||
            !self::isDeterministicConstantArrayLooseBoolOrNullComparison($otherType)
        ) {
            return false;
        }

        return self::getLooseEqualResultForConstantArray($arrayType, $otherType) !== null;
    }

    private static function isDeterministicConstantArrayLooseBoolOrNullComparison(?\PHPStan\Type\Type $type): bool
    {
        if ($type === null) {
            return false;
        }

        return self::isNullType($type) || $type->isTrue()->yes() || $type->isFalse()->yes();
    }

    private static function buildDeterministicConstantArrayLooseBoolOrNullComparisonMessage(
        \PHPStan\Type\Constant\ConstantArrayType $constantArrayType,
        ?\PHPStan\Type\Type $type,
        bool $isEqualComparison,
        bool $equalResult
    ): string
    {
        $comparisonResult = $isEqualComparison ? $equalResult : !$equalResult;
        $otherValue = $type !== null ? $type->describe(VerbosityLevel::value()) : 'null';

        return sprintf(
            'Condition between %s and %s is always %s, %s Use a function e.g. `%s` instead of `$foo %s %s`.',
            $constantArrayType->describe(VerbosityLevel::value()),
            $otherValue,
            $comparisonResult ? 'true' : 'false',
            self::getDeterministicConstantArrayLooseBoolOrNullComparisonExplanation($type, $equalResult),
            self::getDeterministicConstantArrayLooseBoolOrNullComparisonRecommendation($type, $isEqualComparison),
            $isEqualComparison ? '==' : '!=',
            $otherValue
        );
    }

    private static function getDeterministicConstantArrayLooseBoolOrNullComparisonExplanation(
        ?\PHPStan\Type\Type $type,
        bool $equalResult
    ): string
    {
        if ($type !== null && $type->isTrue()->yes()) {
            return $equalResult
                ? 'because non-empty arrays are loosely equal to true.'
                : 'because only non-empty arrays are loosely equal to true.';
        }

        $otherValue = $type !== null ? $type->describe(VerbosityLevel::value()) : 'null';

        return $equalResult
            ? sprintf('because empty arrays are loosely equal to %s.', $otherValue)
            : sprintf('because only empty arrays are loosely equal to %s.', $otherValue);
    }

    private static function getDeterministicConstantArrayLooseBoolOrNullComparisonRecommendation(
        ?\PHPStan\Type\Type $type,
        bool $isEqualComparison
    ): string
    {
        if ($type !== null && $type->isTrue()->yes()) {
            return $isEqualComparison ? 'count($foo) > 0' : 'count($foo) === 0';
        }

        return $isEqualComparison ? 'count($foo) === 0' : 'count($foo) > 0';
    }

    /**
     * @param \PHPStan\Type\Type $arrayType the whole type of the constant array, because only this one says if it is known to be non-empty
     */
    private static function getLooseEqualResultForConstantArray(
        \PHPStan\Type\Type $arrayType,
        ?\PHPStan\Type\Type $type
    ): ?bool
    {
        if ($type === null || $type instanceof \PHPStan\Type\MixedType) {
            return null;
        }

        if ($type instanceof \PHPStan\Type\UnionType) {
            $result = null;

            foreach ($type->getTypes() as $innerType) {
                $innerResult = self::getLooseEqualResultForConstantArray($arrayType, $innerType);
                if ($innerResult === null) {
                    return null;
                }

                if ($result === null) {
                    $result = $innerResult;

                    continue;
                }

                if ($result !== $innerResult) {
                    return null;
                }
            }

            return $result;
        }

        $isNonEmpty = $arrayType->isIterableAtLeastOnce();

        // two arrays can be equal, unless one is always empty and the other one never
        if (!$type->isArray()->no()) {
            return !$isNonEmpty->maybe() && $isNonEmpty->equals($type->isIterableAtLeastOnce()->negate()) ? false : null;
        }

        // e.g. `never`, which accepts everything: PHPStan takes the code for unreachable; only for non-arrays,
        // because without bleeding edge `array{}` accepts a non-empty shape with only optional keys
        if ($type->accepts($arrayType, true)->yes()) {
            return null;
        }

        if (self::isNullType($type) || $type->isFalse()->yes()) {
            return $isNonEmpty->maybe() ? null : $isNonEmpty->no();
        }

        if ($type->isTrue()->yes()) {
            return $isNonEmpty->maybe() ? null : $isNonEmpty->yes();
        }

        if ($type->isBoolean()->yes()) {
            return null;
        }

        return false;
    }

    public static function buildErrorMessage(
        Node   $origNode,
        string $errorMessage,
        int    $line
    ): \PHPStan\Rules\RuleError
    {
        $origNodeClassName = \get_class($origNode);
        $pos = \strrpos($origNodeClassName, '\\');
        if ($pos === false) {
            $origNodeClassNameSimple = $origNodeClassName;
        } else {
            $origNodeClassNameSimple = \substr($origNodeClassName, $pos + 1);
        }

        return \PHPStan\Rules\RuleErrorBuilder::message($origNodeClassNameSimple . ': ' . $errorMessage)
            ->line($line)
            ->identifier('voku.' . \str_replace('_', '', $origNodeClassNameSimple))
            ->build();
    }

    /**
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public static function deduplicateErrors(array $errors): array
    {
        $uniqueErrors = [];
        $seen = [];

        foreach ($errors as $error) {
            $key = $error->getMessage();
            if ($error instanceof \PHPStan\Rules\LineRuleError) {
                $key = \serialize([$error->getLine(), $key]);
            }
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $uniqueErrors[] = $error;
        }

        return $uniqueErrors;
    }

    /**
     * @param \PHPStan\Type\Type|null $type_1
     * @param \PHPStan\Type\Type|null $type_2
     * @param Node $origNode
     * @param Node $cond
     * @param array<int, \PHPStan\Rules\RuleError> $errors
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    private static function checkOnArrayInner(?\PHPStan\Type\Type $type_1, ?\PHPStan\Type\Type $type_2, Node $origNode, Node $cond, array $errors, bool $fixableArray = false): array
    {
        if (!$type_1) {
            return $errors;
        }

        if ($type_1->isArray()->yes()) {
            if ($type_1->isIterableAtLeastOnce()->yes()) {
                $errors[] = self::buildErrorMessage($origNode, 'Non-empty array is never empty.', $cond->getAttribute('startLine'));
            } else {
                $errors[] = self::buildArrayTruthinessError(
                    $origNode,
                    $cond,
                    self::arrayTruthinessMessage($type_2, $origNode, $cond),
                    $fixableArray
                );
            }
        }

        return $errors;
    }

    private static function arrayTruthinessMessage(?\PHPStan\Type\Type $type_2, Node $origNode, Node $cond): string
    {
        // `switch` compares the array with the arm: `case !$flag` does not negate it, and `case null` stands for an empty one
        if ($origNode instanceof Node\Stmt\Switch_) {
            return $type_2 !== null && $type_2->toBoolean()->isFalse()->yes()
                ? sprintf('Use a function e.g. `count($foo) === 0` instead of `$foo == %s`.', $type_2->isNull()->yes() ? 'null' : 'false')
                : 'Use a function e.g. `count($foo) > 0` instead of `$foo`.';
        }

        return $cond instanceof Node\Expr\BooleanNot
            ? 'Use a function e.g. `count($foo) === 0` instead of `!$foo`.'
            : 'Use a function e.g. `count($foo) > 0` instead of `$foo`.';
    }

    /**
     * Attach a semantics-preserving fix only for a plain array variable in if/elseif.
     * PHPStan < 2.3.5 has no removeNode() marker and keeps exactly the previous diagnostic.
     */
    private static function buildArrayTruthinessError(
        Node $origNode,
        Node $cond,
        string $message,
        bool $fixableArray
    ): \PHPStan\Rules\RuleError {
        if (
            !$fixableArray
            || !(new \ReflectionClass(\PHPStan\Rules\RuleErrorBuilder::class))->hasMethod('removeNode')
            || !($origNode instanceof Node\Stmt\If_ || $origNode instanceof Node\Stmt\ElseIf_)
            || !(
                $cond instanceof Node\Expr\Variable
                || (
                    $cond instanceof Node\Expr\BooleanNot
                    && $cond->expr instanceof Node\Expr\Variable
                )
            )
        ) {
            return self::buildErrorMessage($origNode, $message, $cond->getStartLine());
        }

        $nodeName = $origNode instanceof Node\Stmt\If_ ? 'If_' : 'ElseIf_';

        return \PHPStan\Rules\RuleErrorBuilder::message($nodeName . ': ' . $message)
            ->line($cond->getStartLine())
            ->identifier('voku.' . \str_replace('_', '', $nodeName))
            ->fixNode(
                $cond,
                static function (Node\Expr $expression): Node\Expr {
                    $negated = $expression instanceof Node\Expr\BooleanNot;
                    $variable = $negated ? $expression->expr : $expression;
                    $countCall = new Node\Expr\FuncCall(
                        new Node\Name\FullyQualified('count'),
                        [new Node\Arg($variable)]
                    );
                    $zero = new Node\Scalar\LNumber(0);

                    return $negated
                        ? new Node\Expr\BinaryOp\Identical($countCall, $zero)
                        : new Node\Expr\BinaryOp\Greater($countCall, $zero);
                }
            )
            ->build();
    }

    /**
     * `$a ?? $b` and `$a ??= $b` choose a value, they do not compare the two. In `switch` and `match` they are only the
     * arm, which is compared with the subject.
     */
    private static function isCoalesceOfTheOperands(Node $cond, Node $origNode): bool
    {
        return ($cond instanceof BinaryOp\Coalesce || $cond instanceof Node\Expr\AssignOp\Coalesce)
            && !self::isArm($origNode);
    }

    /**
     * An arm is compared with the subject, so an operator in the arm does not say how.
     */
    private static function isArm(Node $origNode): bool
    {
        return $origNode instanceof Node\Stmt\Switch_ || $origNode instanceof Node\Expr\Match_;
    }

    /**
     * `and`, `or` and `xor` combine truth values like `&&` and `||`; they do not compare their operands.
     */
    public static function isWordOperator(Node $node): bool
    {
        return $node instanceof BinaryOp\LogicalAnd
            || $node instanceof BinaryOp\LogicalOr
            || $node instanceof BinaryOp\LogicalXor;
    }

}
