<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\IfConditionBooleanAndRule;
use voku\PHPStan\Rules\IfConditionSwitchCaseRule;


/**
 * @extends RuleTestCase<IfConditionBooleanAndRule>
 */
final class IfConditionSwitchCaseRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new IfConditionSwitchCaseRule([\stdClass::class], true);
    }
    
    public function testIfConditions(): void
    {
        $this->analyse(
            [
                __DIR__ . '/fixtures/IfConditionSwitchCaseRuleFixtures.php',
            ],
            \array_merge([
                [
                    'Switch_: Do not compare objects directly, stdClass and \'\' found.',
                    27,
                ],
                [
                    'Switch_: Do not compare boolean and integer.',
                    35,
                ],
                [
                    'Switch_: Do not compare boolean and string.',
                    43,
                ],
                [
                    'Switch_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
                    66,
                ],
                [
                    'Switch_: Do not compare objects directly, DateTimeImmutable and \'2032-03-04\' found.',
                    73,
                ],
                [
                    'Switch_: Do not compare objects directly, DateTimeImmutable and \'2032-03-04\' found.',
                    76,
                ],
                [
                    'Switch_: Do not compare objects directly, DateTimeImmutable and \'2032-03-04\' found.',
                    79,
                ],
                [
                    'Switch_: Do not compare objects directly, DateTimeImmutable|null and \'2013-04-05\' found.',
                    111,
                ],
                [
                    'Switch_: Do not compare objects directly, DateTimeImmutable and DateTimeImmutable|null found.',
                    125,
                ],
                [
                    'Switch_: Condition between true and false are always false.',
                    170,
                ],
                [
                    'Switch_: Condition between true and false are always false.',
                    199,
                ],
                [
                    'Switch_: Condition between true and false are always false.',
                    205,
                ],
                [
                    'Switch_: Condition between true and false are always false.',
                    211,
                ],
                [
                    'Switch_: Assignment is not allowed here.',
                    240,
                ],
                [
                    'Switch_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
                    319,
                ],
                [
                    'Switch_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
                    369,
                ],
                [
                    'Switch_: Use a function e.g. `count($foo) > 0` instead of `$foo`.',
                    291,
                ],
                [
                    'Switch_: Use a function e.g. `count($foo) > 0` instead of `$foo`.',
                    406,
                ],
                [
                    'Switch_: Use a function e.g. `count($foo) === 0` instead of `$foo == null`.',
                    412,
                ],
                [
                    'Switch_: Use a function e.g. `count($foo) > 0` instead of `$foo`.',
                    418,
                ],
                [
                    'Switch_: Use a function e.g. `count($foo) === 0` instead of `$foo == false`.',
                    424,
                ],
                [
                    'Switch_: Use a function e.g. `count($foo) > 0` instead of `$foo`.',
                    441,
                ],
                [
                    'Switch_: Use a function e.g. `count($foo) === 0` instead of `$foo == false`.',
                    447,
                ],
                [
                    'Switch_: Condition between 0 and bool are falsy, please do not mix types.',
                    459,
                ],
                [
                    'Switch_: Condition between array{\'foo\'} and false is always false, because only empty arrays are loosely equal to false. Use a function e.g. `count($foo) === 0` instead of `$foo == false`.',
                    465,
                ],
                [
                    'Switch_: Do not compare objects directly, DateTimeImmutable and string found.',
                    471,
                ],
                [
                    'Switch_: Do not compare objects directly, stdClass and string found.',
                    477,
                ],
                [
                    'Switch_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
                    477,
                ],
                [
                    'Switch_: Condition between array{} and false is always true, because empty arrays are loosely equal to false. Use a function e.g. `count($foo) === 0` instead of `$foo == false`.',
                    483,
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
                'Switch_: Insane comparison between true and true.',
                27,
            ],
            [
                'Switch_: Condition between true and false are falsy, please do not mix types.',
                79,
            ],
            [
                'Switch_: Insane comparison between true and false.',
                79,
            ],
            [
                'Switch_: Condition between true and false are falsy, please do not mix types.',
                310,
            ],
            [
                'Switch_: Insane comparison between true and false.',
                310,
            ],
        ];
    }
}
