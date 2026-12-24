<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;

/**
 * @implements TraitContextRule<Node\Expr\AssignOp>
 */
class ExtendedAssignOpRule implements TraitContextRule
{
    private ExtendedAssignOpRuleDiagnostics $diagnostics;

    public function __construct(
        ReflectionProvider $reflectionProvider,
        bool $checkForAssignments = false,
        bool $checkYodaConditions = false
    ) {
        $this->diagnostics = new ExtendedAssignOpRuleDiagnostics(
            $reflectionProvider,
            $checkForAssignments,
            $checkYodaConditions
        );
    }

    public function getNodeType(): string
    {
        return Node\Expr\AssignOp::class;
    }

    /**
     * @param Node\Expr\AssignOp $node
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        return $scope->isInTrait() ? [] : $this->findErrors($node, $scope);
    }

    public function findErrors(Node $node, Scope $scope, bool $withHiddenErrors = false): array
    {
        return $this->diagnostics->processNode($node, $scope);
    }
}
