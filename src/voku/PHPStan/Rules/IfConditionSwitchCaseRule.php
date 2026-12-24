<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;

/**
 * @implements TraitContextArmsRule<Node\Stmt\Switch_>
 */
final class IfConditionSwitchCaseRule implements TraitContextArmsRule
{
    /**
     * @var array<int, class-string>
     */
    private array $classesNotInIfConditions;

    private bool $checkForAssignments;

    private bool $checkYodaConditions;

    private ?ReflectionProvider $reflectionProvider;

    private bool $reportDuplicateNativeComparisons;

    private bool $reportAlwaysTrueInLastCondition;

    private bool $treatPhpDocTypesAsCertain;

    /**
     * The first three parameters intentionally keep the legacy positional order.
     *
     * @param array<int, class-string> $classesNotInIfConditions
     */
    public function __construct(
        array $classesNotInIfConditions,
        bool $checkForAssignments = false,
        ?ReflectionProvider $reflectionProvider = null,
        bool $checkYodaConditions = false,
        bool $reportDuplicateNativeComparisons = true,
        bool $reportAlwaysTrueInLastCondition = true,
        bool $treatPhpDocTypesAsCertain = true
    ) {
        $this->reflectionProvider = $reflectionProvider;
        $this->checkForAssignments = $checkForAssignments;
        $this->classesNotInIfConditions = $classesNotInIfConditions;
        $this->checkYodaConditions = $checkYodaConditions;
        $this->reportDuplicateNativeComparisons = $reportDuplicateNativeComparisons;
        $this->reportAlwaysTrueInLastCondition = $reportAlwaysTrueInLastCondition;
        $this->treatPhpDocTypesAsCertain = $treatPhpDocTypesAsCertain;
    }

    public function getNodeType(): string
    {
        return Node\Stmt\Switch_::class;
    }

    /**
     * @param Node\Stmt\Switch_ $node
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        return $scope->isInTrait() ? [] : $this->findErrors($node, $scope);
    }

    public function findErrors(Node $node, Scope $scope, bool $withHiddenErrors = false): array
    {
        return IfConditionHelper::deduplicateErrors(
            \array_merge([], ...\array_column($this->findErrorsOfComparisons($node, $scope, $withHiddenErrors), 2))
        );
    }

    public function findErrorsOfComparisons(Node $node, Scope $scope, bool $withHiddenErrors = false): array
    {
        $comparisons = [];

        foreach ($node->cases as $case) {
            $comparisonsOfCase = [[
                $case->cond ?? $node->cond,
                true,
                IfConditionHelper::processNodeHelper(
                    $scope->getType($node->cond),
                    $case->cond === null ? null : $scope->getType($case->cond),
                    $case->cond ?? $node->cond,
                    [],
                    $this->classesNotInIfConditions,
                    $node,
                    $this->reflectionProvider,
                    $this->checkForAssignments,
                    $this->checkYodaConditions
                ),
            ]];

            if ($case->cond !== null) {
                foreach (
                    IfConditionHelper::nestedObjectComparisons(
                        $case->cond,
                        $scope,
                        $this->classesNotInIfConditions,
                        $node,
                        $this->reflectionProvider
                    ) as [$comparison, $errors]
                ) {
                    $comparisonsOfCase[] = [$comparison, false, $errors];
                }
            }

            foreach ($comparisonsOfCase as [$comparison, $isArm, $errors]) {
                if (!$withHiddenErrors && $case->cond instanceof Node\Expr\BinaryOp) {
                    $errors = IfConditionDiagnosticPolicy::filterBinaryComparison(
                        $case->cond,
                        $scope,
                        $errors,
                        $this->reportDuplicateNativeComparisons,
                        $this->reportAlwaysTrueInLastCondition,
                        $this->treatPhpDocTypesAsCertain
                    );
                }

                $comparisons[] = [$comparison, $isArm, $errors];
            }
        }

        return $comparisons;
    }
}
