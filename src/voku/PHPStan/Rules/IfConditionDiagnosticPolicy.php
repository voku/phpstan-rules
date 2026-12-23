<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\RuleError;
use PHPStan\Type\Type;

/**
 * Output policy for condition diagnostics produced by IfConditionHelper.
 *
 * The helper remains responsible for discovering extension-specific findings. This class only
 * removes a generic truth claim when PHPStan owns the same constant loose comparison, or when
 * PHPStan deliberately suppresses an always-true last condition.
 */
final class IfConditionDiagnosticPolicy
{
    /**
     * Mirrored from PHPStan\Parser\LastConditionVisitor::ATTRIBUTE_NAME.
     *
     * Referencing that class constant from src/ is outside PHPStan's backward-compatibility promise,
     * so the value is pinned by a regression test instead.
     */
    private const LAST_CONDITION_ATTRIBUTE = 'isLastCondition';

    /**
     * @param array<int, RuleError> $errors
     * @param bool                  $isTakenWhenTrue false for a `match` arm that is not compared with `true`
     *
     * @return array<int, RuleError>
     */
    public static function filterBinaryComparison(
        Node\Expr\BinaryOp $condition,
        Scope $scope,
        array $errors,
        bool $reportDuplicateNativeComparisons,
        bool $reportAlwaysTrueInLastCondition,
        bool $treatPhpDocTypesAsCertain,
        bool $isTakenWhenTrue = true
    ): array
    {
        $suppressNativeDuplicate = !$reportDuplicateNativeComparisons
            && self::isProvablyReportedByNativeConstantLooseComparison(
                $condition,
                $scope,
                $reportAlwaysTrueInLastCondition,
                $treatPhpDocTypesAsCertain
            );
        $suppressAlwaysTrue = $isTakenWhenTrue && self::isSuppressedAlwaysTrueLastCondition(
            $condition,
            $scope,
            $reportAlwaysTrueInLastCondition
        );

        if (!$suppressNativeDuplicate && !$suppressAlwaysTrue) {
            return $errors;
        }

        $filtered = [];
        foreach ($errors as $error) {
            $message = $error->getMessage();

            if ($suppressNativeDuplicate && self::isNativeConstantTruthClaim($message)) {
                continue;
            }

            if ($suppressAlwaysTrue && self::isAlwaysTrueBinaryClaim($condition, $message)) {
                continue;
            }

            $filtered[] = $error;
        }

        return $filtered;
    }

    /**
     * A variable alone as the condition: only "Non-empty array is never empty." claims a truth value there.
     *
     * @param array<int, RuleError> $errors
     *
     * @return array<int, RuleError>
     */
    public static function filterBareVariable(
        Node\Expr\Variable $condition,
        Scope $scope,
        array $errors,
        bool $reportAlwaysTrueInLastCondition
    ): array
    {
        if (!self::isSuppressedAlwaysTrueLastCondition($condition, $scope, $reportAlwaysTrueInLastCondition)) {
            return $errors;
        }

        return \array_values(\array_filter(
            $errors,
            static function (RuleError $error): bool {
                return \strpos($error->getMessage(), 'Non-empty array is never empty.') === false;
            }
        ));
    }

    private static function isProvablyReportedByNativeConstantLooseComparison(
        Node\Expr\BinaryOp $condition,
        Scope $scope,
        bool $reportAlwaysTrueInLastCondition,
        bool $treatPhpDocTypesAsCertain
    ): bool
    {
        if (
            !$condition instanceof Node\Expr\BinaryOp\Equal
            &&
            !$condition instanceof Node\Expr\BinaryOp\NotEqual
        ) {
            return false;
        }

        // Mirror PHPStan's ConstantLooseComparisonRule type choice exactly.
        $value = self::constantBooleanValue(
            self::configuredType($condition, $scope, $treatPhpDocTypesAsCertain)
        );
        if ($value === null) {
            return false;
        }

        if (
            $value
            &&
            !$reportAlwaysTrueInLastCondition
            &&
            $condition->getAttribute(self::LAST_CONDITION_ATTRIBUTE) === true
        ) {
            // PHPStan's ConstantLooseComparisonRule deliberately returns no error here.
            return false;
        }

        return true;
    }

    private static function isSuppressedAlwaysTrueLastCondition(
        Node\Expr $condition,
        Scope $scope,
        bool $reportAlwaysTrueInLastCondition
    ): bool
    {
        if (
            $reportAlwaysTrueInLastCondition
            ||
            $condition->getAttribute(self::LAST_CONDITION_ATTRIBUTE) !== true
        ) {
            return false;
        }

        // The messages are built from the PHPDoc-aware types, whatever treatPhpDocTypesAsCertain says.
        return $scope->getType($condition)
            ->toBoolean()
            ->isTrue()
            ->yes();
    }

    private static function configuredType(
        Node\Expr $condition,
        Scope $scope,
        bool $treatPhpDocTypesAsCertain
    ): Type
    {
        if ($treatPhpDocTypesAsCertain) {
            return $scope->getType($condition);
        }

        return $scope->getNativeType($condition);
    }

    private static function constantBooleanValue(Type $type): ?bool
    {
        if ($type->isTrue()->yes()) {
            return true;
        }

        if ($type->isFalse()->yes()) {
            return false;
        }

        return null;
    }

    private static function isNativeConstantTruthClaim(string $message): bool
    {
        return \strpos($message, 'Condition between ') !== false
            && \strpos($message, ' are falsy, please do not mix types.') !== false;
    }

    private static function isAlwaysTrueBinaryClaim(Node\Expr\BinaryOp $condition, string $message): bool
    {
        if (
            self::isNativeConstantTruthClaim($message)
            ||
            \strpos($message, ' is always true') !== false
            ||
            \strpos($message, 'Insane comparison between ') !== false
            ||
            \strpos($message, 'Possible insane comparison between null and ') !== false
            ||
            \strpos($message, 'Non-empty string is never empty.') !== false
        ) {
            return true;
        }

        // For a loose comparison these are advice on PHP 7/8 semantics, for `!==` they only say "always true".
        return $condition instanceof Node\Expr\BinaryOp\NotIdentical
            && (
                \strpos($message, 'Possible insane comparison between ') !== false
                ||
                \strpos($message, 'Do not compare boolean and ') !== false
            );
    }
}
