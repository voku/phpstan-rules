<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * A rule that must not judge a trait by one using class.
 *
 * processNode() returns nothing in a trait. TraitContextComparisonCollector calls findErrors() for every using class, and
 * TraitContextComparisonRule reports what all of them agree on.
 *
 * @internal
 *
 * @template TNodeType of Node
 *
 * @extends Rule<TNodeType>
 */
interface TraitContextRule extends Rule
{
    /**
     * @param TNodeType $node
     * @param bool      $withHiddenErrors also the errors that an option hides: a using class that has one agrees with the others
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public function findErrors(Node $node, Scope $scope, bool $withHiddenErrors = false): array;
}
