<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;

/**
 * A rule for `match` or `switch`: a using class can reach one comparison of an arm and not the next one.
 *
 * @internal
 *
 * @template TNodeType of Node
 *
 * @extends TraitContextRule<TNodeType>
 */
interface TraitContextArmsRule extends TraitContextRule
{
    /**
     * The errors of findErrors(), for every comparison on its own and in the same order for every using class.
     *
     * @param TNodeType $node
     *
     * @return list<array{Node\Expr, bool, array<int, \PHPStan\Rules\RuleError>}> an arm that is compared with the subject
     *                                                                        (true) or a comparison in an arm (false)
     */
    public function findErrorsOfComparisons(Node $node, Scope $scope, bool $withHiddenErrors = false): array;
}
