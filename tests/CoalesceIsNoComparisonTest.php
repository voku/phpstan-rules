<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\ExtendedAssignOpRule;
use voku\PHPStan\Rules\ExtendedBinaryOpRule;
use voku\PHPStan\Rules\IfConditionBooleanNotRule;
use voku\PHPStan\Rules\IfConditionMatchRule;
use voku\PHPStan\Rules\IfConditionRule;
use voku\PHPStan\Rules\IfConditionSwitchCaseRule;
use voku\PHPStan\Rules\IfConditionTernaryOperatorRule;

/**
 * `$a ?? $b` and `$a ??= $b` choose a value. No rule may report them as if they compared the two, but
 * everything inside of them is still checked.
 *
 * @extends RuleTestCase<Rule>
 */
final class CoalesceIsNoComparisonTest extends RuleTestCase
{
    private ?Rule $ruleUnderTest = null;

    protected function getRule(): Rule
    {
        if ($this->ruleUnderTest === null) {
            throw new \LogicException('The rule under test has to be selected by the test method.');
        }

        return $this->ruleUnderTest;
    }

    /**
     * @return array<string, array{0: string, 1: list<array{0: string, 1: int}>}>
     */
    public function provideRules(): array
    {
        return [
            '??=' => [ExtendedAssignOpRule::class, [
                ['Coalesce: Assignment is not allowed here.', 110],
            ]],
            '?? as an operator' => [ExtendedBinaryOpRule::class, []],
            '?? as a condition' => [IfConditionRule::class, [
                ['Identical: Yoda condition is not allowed here.', 108],
                ['Identical: Yoda condition is not allowed here.', 109],
            ]],
            '!' => [IfConditionBooleanNotRule::class, []],
            'ternary' => [IfConditionTernaryOperatorRule::class, []],
            'switch' => [IfConditionSwitchCaseRule::class, [
                ['Switch_: Do not compare boolean and string.', 83],
                ['Switch_: Do not compare boolean and string.', 85],
                ['Switch_: Do not compare objects directly, stdClass and string found.', 98],
                ['Switch_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.', 98],
            ]],
        ];
    }

    /**
     * @dataProvider provideRules
     *
     * @param list<array{0: string, 1: int}> $expectedErrors
     */
    public function testCoalesceIsNotReported(string $ruleClass, array $expectedErrors): void
    {
        $this->ruleUnderTest = $this->createRule($ruleClass);

        $this->analyse([__DIR__ . '/fixtures/CoalesceFixtures.php'], $expectedErrors);
    }

    /**
     * @requires PHP 8.0
     */
    public function testCoalesceIsNotReportedInMatch(): void
    {
        $this->ruleUnderTest = $this->createRule(IfConditionMatchRule::class);

        $this->analyse([__DIR__ . '/fixtures/CoalesceFixtures80.php'], [
            ['Match_: Do not compare boolean and string.', 20],
            ['Match_: Do not compare boolean and string.', 21],
            ['Match_: Do not compare objects directly, stdClass and string found.', 32],
            ['Match_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.', 32],
        ]);
    }

    private function createRule(string $ruleClass): Rule
    {
        $reflectionProvider = $this->createReflectionProvider();

        switch ($ruleClass) {
            case ExtendedAssignOpRule::class:
                return new ExtendedAssignOpRule($reflectionProvider, true, true);
            case ExtendedBinaryOpRule::class:
                return new ExtendedBinaryOpRule($reflectionProvider, true, true);
            case IfConditionRule::class:
                return new IfConditionRule([\stdClass::class], $reflectionProvider, true, true);
            case IfConditionBooleanNotRule::class:
                return new IfConditionBooleanNotRule([\stdClass::class], $reflectionProvider, true, true);
            case IfConditionTernaryOperatorRule::class:
                return new IfConditionTernaryOperatorRule([\stdClass::class], $reflectionProvider, true, true);
            case IfConditionMatchRule::class:
                return new IfConditionMatchRule([\stdClass::class], true, $reflectionProvider, true);
            case IfConditionSwitchCaseRule::class:
                return new IfConditionSwitchCaseRule([\stdClass::class], true, $reflectionProvider, true);
            default:
                throw new \LogicException('Unknown rule: ' . $ruleClass);
        }
    }
}
