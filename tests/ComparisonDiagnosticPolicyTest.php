<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\ElseIfConditionBasicRule;
use voku\PHPStan\Rules\IfConditionMatchRule;
use voku\PHPStan\Rules\IfConditionRule;

/**
 * VPR-3/VPR-5 regression contract.
 *
 * The assertions are message-level on purpose. A line can carry a native-overlap claim and useful
 * extension-only advice at the same time, so comparing only line-number sets would allow the exact
 * finding-loss bug this policy is meant to prevent.
 *
 * @extends RuleTestCase<Rule>
 */
final class ComparisonDiagnosticPolicyTest extends RuleTestCase
{
    private const COMPARISON_FIXTURE = __DIR__ . '/fixtures/ComparisonDiagnosticPolicyFixtures.php';
    private const MATCH_FIXTURE = __DIR__ . '/fixtures/ComparisonDiagnosticPolicyMatchFixtures.php';
    private const EXHAUSTIVE_FIXTURE = __DIR__ . '/fixtures/ExhaustiveLastConditionFixtures.php';

    private ?Rule $ruleUnderTest = null;

    protected function getRule(): Rule
    {
        if ($this->ruleUnderTest === null) {
            throw new \LogicException('The rule under test has to be selected by the test method.');
        }

        return $this->ruleUnderTest;
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testDuplicateSuppressionRemovesOnlyTheGenericNativeOverlapClaim(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            false,
            true,
            true
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertNoMessageContains($messages[11] ?? [], 'Condition between ');
        self::assertMessageContains($messages[11] ?? [], 'empty-string check for numeric values');
        self::assertMessageContains($messages[11] ?? [], 'Possible insane comparison');

        self::assertNoMessageContains($messages[16] ?? [], 'Condition between ');
        self::assertMessageContains($messages[16] ?? [], 'double negative integer conditions');
        self::assertMessageContains($messages[16] ?? [], 'Possible insane comparison');
    }

    /**
     * @requires PHP < 8.0
     */
    public function testPhp7ComparisonSemanticsFailOpenInsteadOfSuppressingExtensionFindings(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            false,
            false,
            true
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertMessageContains($messages[11] ?? [], 'Condition between ');
        self::assertMessageContains($messages[23] ?? [], 'Condition between ');
    }

    public function testDefaultDuplicateReportingKeepsTheExistingGenericClaim(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            true,
            true,
            true
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertMessageContains($messages[11] ?? [], 'Condition between ');
        self::assertMessageContains($messages[16] ?? [], 'Condition between ');
    }

    public function testPhpDocConstantOverlapIsSuppressedWhenPhpDocTypesAreCertain(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            false,
            true,
            true
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertNoMessageContains($messages[45] ?? [], 'Condition between ');
    }

    public function testPhpDocConstantOverlapFailsOpenWhenPhpDocTypesAreNotCertain(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            false,
            true,
            false
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertMessageContains(
            $messages[45] ?? [],
            'Condition between ',
            'PHPStan uses the native type with treatPhpDocTypesAsCertain=false, so suppression must fail open.'
        );
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testAlwaysTrueLastElseIfDropsOnlyTheTruthClaimWhenThePhpStanFlagIsOff(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            true,
            false,
            true
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertNoMessageContains($messages[23] ?? [], 'Condition between ');
        self::assertMessageContains($messages[23] ?? [], 'double negative integer conditions');
        self::assertMessageContains($messages[23] ?? [], 'Possible insane comparison');
    }

    public function testAlwaysTrueLastElseIfIsReportedWhenThePhpStanFlagIsOn(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            true,
            true,
            true
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertMessageContains($messages[23] ?? [], 'Condition between ');
    }

    public function testSwitchCaseBeforeDefaultIsNotTreatedAsALastCondition(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            true,
            false,
            true
        );

        $messages = $this->messagesByLine([self::COMPARISON_FIXTURE]);

        self::assertMessageContains($messages[33] ?? [], 'Condition between ');
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testMatchArmBeforeDefaultIsNotTreatedAsALastCondition(): void
    {
        $this->ruleUnderTest = new IfConditionRule(
            [],
            $this->createReflectionProvider(),
            false,
            false,
            true,
            false,
            true
        );

        $messages = $this->messagesByLine([self::MATCH_FIXTURE]);

        self::assertMessageContains($messages[12] ?? [], 'Condition between ');
    }

    /**
     * One rule per test: RuleTestCase caches the analyser, so a rule selected after the first run is ignored.
     *
     * @return array<string, array{0: string}>
     */
    public function provideRulesForExhaustiveConditions(): array
    {
        return [
            'comparison itself' => ['IfConditionRule'],
            'match arm' => ['IfConditionMatchRule'],
        ];
    }

    /**
     * PHPStan does not report an always-true last elseif / match arm, because it makes an exhaustive
     * check readable. "Insane comparison between X and X" is the same claim in our words.
     *
     * @requires PHP >= 8.0
     *
     * @dataProvider provideRulesForExhaustiveConditions
     */
    public function testExhaustiveLastConditionIsSilentWhenThePhpStanFlagIsOff(string $ruleName): void
    {
        $messages = $this->messagesForExhaustiveConditions($ruleName, false);

        foreach ([13, 25, 44, 53, 61, 73, 82, 94, 106, 202] as $line) {
            static::assertSame([], $messages[$line] ?? [], 'Line ' . $line);
        }
        self::assertMessageContains($messages[35] ?? [], 'Insane comparison between ', 'An arm before default is not the last condition.');
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testExhaustiveLastConditionIsReportedWhenThePhpStanFlagIsOn(): void
    {
        $messages = $this->messagesForExhaustiveConditions('IfConditionRule', true);

        self::assertMessageContains($messages[13] ?? [], 'Insane comparison between ');
        self::assertMessageContains($messages[25] ?? [], 'Insane comparison between ');
        self::assertMessageContains($messages[44] ?? [], 'Possible insane comparison between null and ');
        self::assertMessageContains($messages[53] ?? [], 'Possible insane comparison between null and ');
        self::assertMessageContains($messages[61] ?? [], 'Non-empty string is never empty.');
        self::assertMessageContains($messages[73] ?? [], "Possible insane comparison between 'none' and int");
        self::assertMessageContains($messages[82] ?? [], 'Possible insane comparison between null and ');
        self::assertMessageContains($messages[94] ?? [], 'Do not compare boolean and string.');
        self::assertMessageContains($messages[106] ?? [], 'Do not compare boolean and integer.');
        self::assertMessageContains($messages[202] ?? [], ' is always true, please do not mix types.');
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testExhaustiveLastMatchArmIsReportedWhenThePhpStanFlagIsOn(): void
    {
        $messages = $this->messagesForExhaustiveConditions('IfConditionMatchRule', true);

        foreach ([25, 53, 106] as $line) {
            self::assertMessageContains($messages[$line] ?? [], 'Insane comparison between true and true.', 'Line ' . $line);
        }
    }

    /**
     * Only an always-true condition makes an exhaustive check readable. One that never matches is a bug.
     *
     * @requires PHP >= 8.0
     */
    public function testLastConditionThatNeverMatchesIsReportedWhenThePhpStanFlagIsOff(): void
    {
        $messages = $this->messagesForExhaustiveConditions('IfConditionRule', false);

        self::assertMessageContains($messages[117] ?? [], 'Insane comparison between ');
        self::assertMessageContains($messages[131] ?? [], 'Insane comparison between ');
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testLastMatchArmThatNeverMatchesIsReportedWhenThePhpStanFlagIsOff(): void
    {
        $messages = $this->messagesForExhaustiveConditions('IfConditionMatchRule', false);

        self::assertMessageContains($messages[131] ?? [], 'Insane comparison between true and false.');
        self::assertMessageContains($messages[139] ?? [], 'Insane comparison between false and true.', 'The arm is true, so match (false) never takes it.');
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testBareArrayAsLastConditionFollowsThePhpStanFlag(): void
    {
        $messages = $this->messagesForExhaustiveConditions('ElseIfConditionBasicRule', false);

        static::assertSame([], $messages[150] ?? []);
        self::assertMessageContains($messages[162] ?? [], 'Non-empty array is never empty.', 'An elseif before else is not the last condition.');
        self::assertMessageContains($messages[176] ?? [], 'Non-empty array is never empty.', 'A condition that never matches is a bug.');
        self::assertMessageContains($messages[190] ?? [], 'Use a function e.g. `count($foo) > 0`', 'Advice says nothing about always true.');
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testBareArrayAsLastConditionIsReportedWhenThePhpStanFlagIsOn(): void
    {
        $messages = $this->messagesForExhaustiveConditions('ElseIfConditionBasicRule', true);

        self::assertMessageContains($messages[150] ?? [], 'Non-empty array is never empty.');
    }

    /**
     * With treatPhpDocTypesAsCertain: false PHPStan does not claim more, so this extension must not either.
     *
     * @requires PHP >= 8.0
     *
     * @dataProvider provideRulesForExhaustiveConditions
     */
    public function testExhaustiveLastConditionByPhpDocIsSilentWhenPhpDocTypesAreNotCertain(string $ruleName): void
    {
        $messages = $this->messagesForExhaustiveConditions($ruleName, false, false);

        static::assertSame([], $messages[25] ?? []);
        static::assertSame([], $messages[73] ?? []);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function messagesForExhaustiveConditions(string $ruleName, bool $reportAlwaysTrueInLastCondition, bool $treatPhpDocTypesAsCertain = true): array
    {
        $reflectionProvider = $this->createReflectionProvider();

        switch ($ruleName) {
            case 'ElseIfConditionBasicRule':
                $this->ruleUnderTest = new ElseIfConditionBasicRule([], $reflectionProvider, false, false, $reportAlwaysTrueInLastCondition);

                break;
            case 'IfConditionMatchRule':
                $this->ruleUnderTest = new IfConditionMatchRule([], false, $reflectionProvider, false, true, $reportAlwaysTrueInLastCondition, $treatPhpDocTypesAsCertain);

                break;
            default:
                $this->ruleUnderTest = new IfConditionRule([], $reflectionProvider, false, false, true, $reportAlwaysTrueInLastCondition, $treatPhpDocTypesAsCertain);
        }

        return $this->messagesByLine([self::EXHAUSTIVE_FIXTURE]);
    }

    /**
     * @param array<int, string> $files
     *
     * @return array<int, array<int, string>>
     */
    private function messagesByLine(array $files): array
    {
        $messages = [];
        foreach ($this->gatherAnalyserErrors($files) as $error) {
            $line = $error->getLine();
            $messages[$line][] = $error->getMessage();
        }

        return $messages;
    }

    /**
     * @param array<int, string> $messages
     */
    private static function assertMessageContains(array $messages, string $needle, string $message = ''): void
    {
        foreach ($messages as $actualMessage) {
            if (\strpos($actualMessage, $needle) !== false) {
                static::assertTrue(true);

                return;
            }
        }

        static::fail($message !== '' ? $message : 'No diagnostic contained: ' . $needle);
    }

    /**
     * @param array<int, string> $messages
     */
    private static function assertNoMessageContains(array $messages, string $needle): void
    {
        foreach ($messages as $actualMessage) {
            static::assertStringNotContainsString($needle, $actualMessage);
        }

        static::assertTrue(true);
    }
}
