<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Publishes only trait diagnostics that are valid in every observed using-class context.
 *
 * @phpstan-import-type Context from TraitContextComparisonCollector
 * @phpstan-import-type Constants from TraitContextComparisonCollector
 * @phpstan-import-type Finding from TraitContextComparisonCollector
 *
 * @phpstan-type UsingClass array{
 *     description: string,
 *     reach: int,
 *     condition: list<string>,
 *     constants: array<string, Constants>,
 *     findings: list<Finding>
 * }
 *
 * @implements Rule<CollectedDataNode>
 */
final class TraitContextComparisonRule implements Rule
{
    /**
     * The texts that say something about the result of a comparison and name its types or values. What is left without them
     * tells the kind of the finding. PHPStan shortens long strings, so a constant cannot contain the end of such a text.
     */
    private const TEXTS_ABOUT_RESULTS = [
        '~^(\w+: )(?:Possible i|I)nsane (comparison) between .+$~s',
        '~^(\w+: Condition) between .+( are (?:falsy, please do not mix types|always false)\.)$~s',
        '~^(\w+: Condition) between .+( is always (?:true|false),).+$~s',
    ];

    /**
     * The texts that only say that two types or values do not fit.
     */
    private const TEXTS_ABOUT_TYPES = [
        '~^(\w+: (?:Do not compare objects directly|Do not cast objects magically, please use `__toString` here), ).+ (found\.)$~s',
        '~^(\w+: )(?:string|array) .+( in combination with ).+( is not allowed\.)$~s',
    ];

    /**
     * The texts about a truth value name no value, but depend on the type: `$foo == true` has another one for an array, a
     * string and an integer.
     */
    private const TEXTS_ABOUT_TRUTH_VALUES = '~^(\w+: )(?:Do not compare boolean and .+|Non-empty array is never empty\.|Use a function e\.g\. .+)$~s';

    private ReflectionProvider $reflectionProvider;

    public function __construct(ReflectionProvider $reflectionProvider)
    {
        $this->reflectionProvider = $reflectionProvider;
    }

    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /**
     * @param CollectedDataNode $node
     *
     * @return array<int, \PHPStan\Rules\RuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $contexts = [];
        foreach ($node->get(TraitContextComparisonCollector::class) as $fileData) {
            foreach ($fileData as $context) {
                $contexts[$context['trait']][$context['class']][] = $context;
            }
        }

        $errors = [];
        foreach ($contexts as $traitName => $contextsOfTrait) {
            // looked up here, because PHPStan can load the collected data from a cache of another directory
            $traitFile = $this->reflectionProvider->hasClass($traitName)
                ? $this->reflectionProvider->getClass($traitName)->getFileName()
                : null;
            if ($traitFile === null) {
                continue;
            }

            $checksOfNodes = [];
            \ksort($contextsOfTrait);
            foreach ($contextsOfTrait as $className => $contextsOfClass) {
                foreach (self::checksOfUsingClass($contextsOfClass) as $nodeKey => $checks) {
                    foreach ($checks as $number => $usingClass) {
                        $checksOfNodes[$nodeKey][$number][$className] = $usingClass;
                    }
                }
            }

            foreach ($checksOfNodes as $checks) {
                foreach (self::commonFindings($checks) as [$finding, $description]) {
                    $builder = RuleErrorBuilder::message($finding['message'])
                        ->line($finding['line'])
                        ->file($traitFile);

                    if ($description !== null) {
                        // not as a part of the file name, because PHPStan needs the name to find the ignore comments of the trait
                        $builder->tip('Reported in context of ' . $description . '.');
                    }

                    if ($finding['identifier'] !== null) {
                        $builder->identifier($finding['identifier']);
                    }

                    $errors[] = $builder->build();
                }
            }
        }

        return $errors;
    }

    /**
     * @param list<Context> $contexts of one using class in one trait
     *
     * @return array<string, array<int, UsingClass>> every check of a node, by node and position
     */
    private static function checksOfUsingClass(array $contexts): array
    {
        $closures = [];
        $reachOfCode = [];
        foreach ($contexts as $context) {
            if ($context['isClosure']) {
                $closures[] = $context;
            }
            if ($context['reach'] !== TraitContextComparisonCollector::REACHED) {
                $reachOfCode[\implode(':', $context['position'])] = $context['reach'];
            }
        }

        $checksOfNodes = [];
        foreach ($contexts as $context) {
            $reachOfNode = $context['reach'];
            foreach ($closures as $closure) {
                if (
                    $context['position'][0] >= $closure['position'][0]
                    && $context['position'][1] <= $closure['position'][1]
                ) {
                    $reachOfNode = \min($reachOfNode, $closure['reach']);
                }
            }

            $nodeKey = $context['node'] . ':' . \implode(':', $context['position']);
            foreach ($context['checks'] as $number => $check) {
                $reach = $reachOfNode;
                foreach ($check['code'] as $position) {
                    $reach = \min($reach, $reachOfCode[\implode(':', $position)] ?? $reach);
                }

                $checksOfNodes[$nodeKey][$number] = [
                    'description' => $context['description'],
                    'reach' => $reach,
                    'condition' => $check['condition'],
                    'constants' => $check['constants'],
                    'findings' => $check['findings'],
                ];
            }
        }

        return $checksOfNodes;
    }

    /**
     * Findings of a kind that every using class has. Their types can differ, e.g. `int` and `int|null`, then each text
     * is reported once, for the first using class that has it.
     *
     * @param array<int, array<string, UsingClass>> $checks of one node
     *
     * @return list<array{Finding, null|string}>
     */
    private static function commonFindings(array $checks): array
    {
        $common = [];
        $isReported = [];
        foreach ($checks as $usingClasses) {
            $voters = self::voters($usingClasses);
            $commonKinds = self::commonKinds($voters);
            foreach ($voters as $voter) {
                foreach ($voter['findings'] as $finding) {
                    if (
                        $finding['isHidden']
                        || isset($isReported[$finding['line'] . ':' . $finding['message']])
                        || isset($isReported[$finding['line'] . ':' . $finding['messageWithoutClassName']])
                        || !isset($commonKinds[self::kind($finding)])
                    ) {
                        continue;
                    }

                    $isReported[$finding['line'] . ':' . $finding['message']] = true;
                    $isReported[$finding['line'] . ':' . $finding['messageWithoutClassName']] = true;

                    $common[] = [$finding, self::isSameEverywhere($finding, $voters) ? null : $voter['description']];
                }
            }
        }

        return $common;
    }

    /**
     * The using classes that reach the code. Only if there is none, those whose child classes may reach it.
     *
     * @param array<string, UsingClass> $usingClasses
     *
     * @return array<string, UsingClass>
     */
    private static function voters(array $usingClasses): array
    {
        $votersByReach = [];
        foreach ($usingClasses as $className => $usingClass) {
            $votersByReach[$usingClass['reach']][$className] = $usingClass;
        }

        return $votersByReach[TraitContextComparisonCollector::REACHED]
            ?? $votersByReach[TraitContextComparisonCollector::REACHED_BY_CHILD_CLASS]
            ?? [];
    }

    /**
     * @param array<string, UsingClass> $voters
     *
     * @return array<string, Finding> one finding of every kind that all of them have
     */
    private static function commonKinds(array $voters): array
    {
        $commonKinds = null;
        foreach ($voters as $voter) {
            $kinds = [];
            foreach ($voter['findings'] as $finding) {
                $kinds[self::kind($finding)] = $finding;
            }
            $commonKinds = $commonKinds === null ? $kinds : \array_intersect_key($commonKinds, $kinds);
        }

        return \array_filter($commonKinds ?? [], static function (array $finding) use ($voters): bool {
            $isAboutResult = self::isOneOf(self::TEXTS_ABOUT_RESULTS, $finding);

            // e.g. "Do not compare boolean and string." names no value, so it is true for every value
            return (!$isAboutResult && !self::isOneOf(self::TEXTS_ABOUT_TYPES, $finding))
                || self::isTrueWithoutOtherConstants($voters, $isAboutResult);
        });
    }

    /**
     * `self::TYPE === 1` can be true in one using class and false in another. So the finding of every using class has to be
     * true without the comparisons of two constants that are not the same everywhere.
     *
     * @param array<string, UsingClass> $voters
     */
    private static function isTrueWithoutOtherConstants(array $voters, bool $isAboutResult): bool
    {
        $isSame = [];
        foreach ($voters as $voter) {
            foreach ($voter['constants'] as $part => $constants) {
                $isSame[$part] ??= $constants === null ? null : self::areSameConstants($part, $voters, $isAboutResult);
            }
        }

        foreach ($voters as $voter) {
            $constantsOfVoter = \array_filter($voter['constants'], static function (?array $constants, string $part) use ($isSame): bool {
                return $constants === null || $isSame[$part] === true;
            }, \ARRAY_FILTER_USE_BOTH);

            if (
                self::isDecidedBy($voter['constants'], $voter['condition'])
                && !self::isDecidedBy($constantsOfVoter, $voter['condition'])
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * If two constants are equal, a text about the result needs them in every using class.
     *
     * @param array<string, UsingClass> $voters
     */
    private static function areSameConstants(string $part, array $voters, bool $isAboutResult): bool
    {
        $known = [];
        $isKnownEverywhere = true;
        foreach ($voters as $voter) {
            if (!\array_key_exists($part, $voter['constants'])) {
                return false;
            }

            $constants = $voter['constants'][$part];
            if ($constants === null) {
                $isKnownEverywhere = false;
            } else {
                $known[$constants[0]] = $constants[1];
            }
        }

        return \count($known) === 1
            && ($isKnownEverywhere || !$isAboutResult || !\in_array(true, $known, true));
    }

    /**
     * @param array<string, Constants> $operands
     * @param list<string>             $condition the operands in the order of the code, each `&&` and `||` after its two operands
     */
    private static function isDecidedBy(array $operands, array $condition): bool
    {
        $results = [];
        foreach ($condition as $part) {
            if ($part === TraitContextComparisonCollector::ONE_OPERAND || $part === TraitContextComparisonCollector::BOTH_OPERANDS) {
                $right = \array_pop($results);
                $left = \array_pop($results);
                $results[] = $part === TraitContextComparisonCollector::ONE_OPERAND ? $left || $right : $left && $right;
            } else {
                $results[] = \array_key_exists($part, $operands);
            }
        }

        return $results === [true];
    }

    /**
     * @param list<string> $texts
     * @param Finding      $finding
     */
    private static function isOneOf(array $texts, array $finding): bool
    {
        return \preg_replace($texts, '', $finding['message']) !== $finding['message'];
    }

    /**
     * @param Finding                   $finding
     * @param array<string, UsingClass> $voters
     */
    private static function isSameEverywhere(array $finding, array $voters): bool
    {
        foreach ($voters as $voter) {
            $isSame = false;
            foreach ($voter['findings'] as $otherFinding) {
                $isSame = $isSame
                    || ($otherFinding['line'] === $finding['line'] && $otherFinding['message'] === $finding['message']);
            }

            if (!$isSame) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param Finding $finding
     */
    private static function kind(array $finding): string
    {
        return $finding['line'] . ':' . $finding['identifier'] . ':' . \preg_replace(
            \array_merge(self::TEXTS_ABOUT_RESULTS, self::TEXTS_ABOUT_TYPES, [self::TEXTS_ABOUT_TRUTH_VALUES]),
            '$1$2$3',
            $finding['message']
        );
    }
}
