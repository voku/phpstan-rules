<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\IfConditionBooleanAndRule;
use voku\PHPStan\Rules\IfConditionMatchRule;
use voku\PHPStan\Rules\IfConditionSwitchCaseRule;


/**
 * @extends RuleTestCase<IfConditionBooleanAndRule>
 */
final class IfConditionMatchRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new IfConditionMatchRule([\stdClass::class], true);
    }

    /**
     * @requires PHP 8.1
     */
    public function testEnumMatchIsAllowed(): void
    {
        $this->analyse(
            [
                __DIR__ . '/fixtures/MatchTestMembershipLevel.php',
                __DIR__ . '/fixtures/MatchTestStatus.php',
            ],
            []
        );
    }

    /**
     * @requires PHP 8.0
     */
    public function testIfConditions(): void
    {
        $this->analyse(
            [
                __DIR__ . '/fixtures/IfConditionMatchRuleFixtures.php',
            ],
            \array_merge([
                [
                    'Match_: Do not compare objects directly, stdClass and \'\' found.',
                    22,
                ],
                [
                    'Match_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
                    51,
                ],
                [
                    'Match_: Do not compare objects directly, DateTimeImmutable and \'2032-03-04\' found.',
                    57,
                ],
                [
                    'Match_: Do not compare objects directly, DateTimeImmutable and \'2032-03-04\' found.',
                    61,
                ],
                [
                    'Match_: Do not compare objects directly, DateTimeImmutable and \'2032-03-04\' found.',
                    65,
                ],
                [
                    'Match_: Do not compare objects directly, DateTimeImmutable|null and \'2013-04-05\' found.',
                    93,
                ],
                [
                    'Match_: Do not compare objects directly, DateTimeImmutable and DateTimeImmutable|null found.',
                    105,
                ],
                [
                    'Match_: Condition between true and false are always false.',
                    144,
                ],
                [
                    'Match_: Condition between true and false are always false.',
                    169,
                ],
                [
                    'Match_: Condition between true and false are always false.',
                    174,
                ],
                [
                    'Match_: Condition between true and false are always false.',
                    179,
                ],
                [
                    'Match_: Assignment is not allowed here.',
                    205,
                ],
                [
                    'Match_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
                    269,
                ],
                [
                    'Match_: Insane comparison between true and false.',
                    247,
                ],
                [
                    'Match_: Condition between 0 and bool are falsy, please do not mix types.',
                    341,
                ],
                [
                    'Match_: Do not compare objects directly, DateTimeImmutable and string found.',
                    352,
                ],
                [
                    'Match_: Do not compare objects directly, stdClass and string found.',
                    357,
                ],
                [
                    'Match_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
                    357,
                ],
            ], self::looseComparisonFoldingErrors())
        );
    }

    /**
     * PHPStan >= 2.3.6 folds a loose comparison with an object or array operand to a constant
     * boolean, so these case conditions are reported by the subject comparison too.
     *
     * @return list<array{0: string, 1: int}>
     */
    private static function looseComparisonFoldingErrors(): array
    {
        // Read the project's lock state: the PHPStan phar ships its own Composer\InstalledVersions.
        $installed = require __DIR__ . '/../vendor/composer/installed.php';
        if (\version_compare($installed['versions']['phpstan/phpstan']['version'], '2.3.6', '<')) {
            return [];
        }

        return [
            [
                'Match_: Insane comparison between true and true.',
                22,
            ],
            [
                'Match_: Condition between true and false are falsy, please do not mix types.',
                65,
            ],
            [
                'Match_: Insane comparison between true and false.',
                65,
            ],
            [
                'Match_: Condition between true and false are falsy, please do not mix types.',
                261,
            ],
            [
                'Match_: Insane comparison between true and false.',
                261,
            ],
            [
                'Match_: Insane comparison between false and false.',
                325,
            ],
        ];
    }
}
