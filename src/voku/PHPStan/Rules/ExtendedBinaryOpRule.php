<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;

/**
 * @implements TraitContextRule<Node\Expr\BinaryOp>
 */
class ExtendedBinaryOpRule implements TraitContextRule
{
    private ?ExtendedBinaryOpRuleDiagnostics $diagnostics = null;

    public function getNodeType(): string
    {
        return Node\Expr\BinaryOp::class;
    }

    /**
     * @param Node\Expr\BinaryOp $node
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        return $scope->isInTrait() ? [] : $this->findErrors($node, $scope);
    }

    public function findErrors(Node $node, Scope $scope, bool $withHiddenErrors = false): array
    {
        return $this->getDiagnostics()->processNode($node, $scope);
    }

    private function getDiagnostics(): ExtendedBinaryOpRuleDiagnostics
    {
        if ($this->diagnostics === null) {
            $this->diagnostics = new ExtendedBinaryOpRuleDiagnostics();
        }

        return $this->diagnostics;
    }
}
