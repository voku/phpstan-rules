<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Analyser\Analyser;
use PHPStan\Analyser\AnalyserResultFinalizer;
use PHPStan\Analyser\Error;
use PHPStan\Analyser\NodeScopeResolver;
use PHPStan\File\FileHelper;
use PHPStan\Php\PhpVersion;
use PHPStan\Testing\PHPStanTestCase;

/**
 * A finding in a trait is reported once, in the file of the trait, and only if every using class that can reach the code
 * has a finding of this kind. This holds for every condition and operator rule of rules.neon.
 */
final class TraitContextEveryRuleIntegrationTest extends PHPStanTestCase
{
    private const FIXTURES = __DIR__ . '/fixtures/TraitContext/';

    private static string $config = 'every-rule.neon';

    /**
     * @return array<int, string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [
            \dirname(__DIR__) . '/rules.neon',
            self::FIXTURES . self::$config,
        ];
    }

    protected function tearDown(): void
    {
        self::$config = 'every-rule.neon';

        parent::tearDown();
    }

    public function testFindingsOfEveryRuleAreReportedOnceIfAllUsingClassesAgree(): void
    {
        $expected = $this->findingsOfEveryRule();

        static::assertSame($expected, $this->findings('EveryRuleTrait', 'EveryRuleConsumerOne'));
        static::assertSame($expected, $this->findings('EveryRuleTrait', 'EveryRuleConsumerOne', 'EveryRuleConsumerTwo'));
    }

    public function testNoFindingIsReportedIfOneUsingClassDisagrees(): void
    {
        static::assertSame([], $this->findings('EveryRuleTrait', 'EveryRuleConsumerOne', 'EveryRuleConsumerTwo', 'EveryRuleOtherConsumer'));
    }

    /**
     * @requires PHP 8.0
     */
    public function testMatchFollowsTheSameRule(): void
    {
        static::assertContains(
            "12 voku.Match Match_: Do not compare objects directly, stdClass and 'foo' found.",
            $this->findings('EveryRuleMatchTrait', 'EveryRuleMatchConsumer')
        );
        static::assertSame([], $this->findings('EveryRuleMatchTrait', 'EveryRuleMatchConsumer', 'EveryRuleMatchOtherConsumer'));
    }

    public function testAFindingThatDiffersOnlyInATypeIsReportedForEveryUsingClass(): void
    {
        $contexts = [];
        foreach ($this->findings('EveryRuleTrait', 'EveryRuleConsumerOne', 'EveryRuleNullableConsumer') as $finding) {
            if (\strpos($finding, ' Reported in context of ') !== false) {
                $contexts[] = $finding;
            }
        }

        static::assertSame([
            "52 voku.Equal Equal: Condition between 'foo' and int are falsy, please do not mix types. Reported in context of class EveryRuleConsumerOne.",
            "52 voku.Equal Equal: Condition between 'foo' and int|null are falsy, please do not mix types. Reported in context of class EveryRuleNullableConsumer.",
            "52 voku.Equal Equal: Possible insane comparison between 'foo' and int. Reported in context of class EveryRuleConsumerOne.",
            "52 voku.Equal Equal: Possible insane comparison between 'foo' and int|null. Reported in context of class EveryRuleNullableConsumer.",
            "52 voku.Ternary Ternary: Condition between 'foo' and int are falsy, please do not mix types. Reported in context of class EveryRuleConsumerOne.",
            "52 voku.Ternary Ternary: Condition between 'foo' and int|null are falsy, please do not mix types. Reported in context of class EveryRuleNullableConsumer.",
            "52 voku.Ternary Ternary: Possible insane comparison between 'foo' and int. Reported in context of class EveryRuleConsumerOne.",
            "52 voku.Ternary Ternary: Possible insane comparison between 'foo' and int|null. Reported in context of class EveryRuleNullableConsumer.",
        ], $contexts);
    }

    public function testUsingClassesThatAreNamedCompareConstantsOrCannotReachTheCode(): void
    {
        static::assertSame([
            '12 voku.Equal Equal: Condition between 5 and UsingClassUser are falsy, please do not mix types.',
            '12 voku.Equal Equal: Do not compare objects directly, UsingClassUser and 5 found.',
            '18 voku.Equal Equal: Condition between 5 and $this(UsingClassGroup) are falsy, please do not mix types. Reported in context of class UsingClassGroup.',
            '18 voku.Equal Equal: Do not compare objects directly, $this(UsingClassGroup) and 5 found. Reported in context of class UsingClassGroup.',
            '29 voku.Identical Identical: Insane comparison between 1 and 2.',
            '29 voku.Identical Identical: Insane comparison between 2 and 1.',
            '36 voku.BooleanNot BooleanNot: Use a function e.g. `count($foo) === 0` instead of `!$foo`.',
            '45 voku.Equal Equal: Condition between 1 and 2 are falsy, please do not mix types.',
            '45 voku.Equal Equal: Condition between 2 and 1 are falsy, please do not mix types.',
            '45 voku.Equal Equal: Insane comparison between 1 and 2.',
            '45 voku.Equal Equal: Insane comparison between 2 and 1.',
        ], $this->findings('UsingClassTrait', 'UsingClassUser', 'UsingClassGroup'));
    }

    public function testTwoConstantsMustBeTheSameInEveryUsingClass(): void
    {
        static::assertSame([
            '103 voku.Equal Equal: Do not compare boolean and string.',
            "103 voku.Equal Equal: string ('') in combination with non-string (bool) is not allowed. Reported in context of class ConstantsOfOffer.",
            "103 voku.Equal Equal: string ('') in combination with non-string (false) is not allowed. Reported in context of class ConstantsOfInvoice.",
            "36 voku.Equal Equal: Condition between array{'foo'} and null is always false, because only empty arrays are loosely equal to null. Use a function e.g. `count(\$foo) === 0` instead of `\$foo == null`.",
            "36 voku.Equal Equal: Possible insane comparison between null and array{'foo'}.",
            "36 voku.Equal Equal: array (array{'foo'}) in combination with non-array (null) is not allowed.",
            "37 voku.Identical Identical: Insane comparison between 'application/vnd.api…' and 'application/vnd.api…'.",
            '44 voku.Equal Equal: Do not compare boolean and string.',
            "50 voku.Identical Identical: Insane comparison between 'foo' and 5. Reported in context of class ConstantsOfOffer.",
            "50 voku.Identical Identical: Insane comparison between 5 and 'foo'. Reported in context of class ConstantsOfOffer.",
            "50 voku.Identical Identical: Possible insane comparison between 'foo' and int. Reported in context of class ConstantsOfInvoice.",
            "50 voku.Ternary Ternary: Insane comparison between 'foo' and 5. Reported in context of class ConstantsOfOffer.",
            "50 voku.Ternary Ternary: Insane comparison between 5 and 'foo'. Reported in context of class ConstantsOfOffer.",
            "50 voku.Ternary Ternary: Possible insane comparison between 'foo' and int. Reported in context of class ConstantsOfInvoice.",
            "56 voku.Equal Equal: Condition between '7' and 5|6 are falsy, please do not mix types. Reported in context of class ConstantsOfInvoice.",
            "56 voku.Equal Equal: Condition between '7' and int are falsy, please do not mix types. Reported in context of class ConstantsOfOffer.",
            "56 voku.Equal Equal: Condition between 5|6 and '7' are falsy, please do not mix types. Reported in context of class ConstantsOfInvoice.",
            "56 voku.Ternary Ternary: Condition between '7' and 5|6 are falsy, please do not mix types. Reported in context of class ConstantsOfInvoice.",
            "56 voku.Ternary Ternary: Condition between '7' and int are falsy, please do not mix types. Reported in context of class ConstantsOfOffer.",
            "56 voku.Ternary Ternary: Condition between 5|6 and '7' are falsy, please do not mix types. Reported in context of class ConstantsOfInvoice.",
            "89 voku.Identical Identical: Insane comparison between '' and null. Reported in context of class ConstantsOfOffer.",
            "89 voku.Identical Identical: Insane comparison between null and ''. Reported in context of class ConstantsOfOffer.",
            '89 voku.Identical Identical: Possible insane comparison between null and string. Reported in context of class ConstantsOfInvoice.',
            '90 voku.Equal Equal: Possible insane comparison between null and array<int, string>. Reported in context of class ConstantsOfOffer.',
            "90 voku.Equal Equal: Possible insane comparison between null and array{'foo'}. Reported in context of class ConstantsOfInvoice.",
            '90 voku.Equal Equal: array (array<int, string>) in combination with non-array (null) is not allowed. Reported in context of class ConstantsOfOffer.',
            "90 voku.Equal Equal: array (array{'foo'}) in combination with non-array (null) is not allowed. Reported in context of class ConstantsOfInvoice.",
            '97 voku.Equal Equal: Condition between array{int} and null is always false, because only empty arrays are loosely equal to null. Use a function e.g. `count($foo) === 0` instead of `$foo == null`. Reported in context of class ConstantsOfInvoice.',
            '97 voku.Equal Equal: Condition between array{string} and null is always false, because only empty arrays are loosely equal to null. Use a function e.g. `count($foo) === 0` instead of `$foo == null`. Reported in context of class ConstantsOfOffer.',
            '97 voku.Equal Equal: Possible insane comparison between null and array{int}. Reported in context of class ConstantsOfInvoice.',
            '97 voku.Equal Equal: Possible insane comparison between null and array{string}. Reported in context of class ConstantsOfOffer.',
            '97 voku.Equal Equal: array (array{int}) in combination with non-array (null) is not allowed. Reported in context of class ConstantsOfInvoice.',
            '97 voku.Equal Equal: array (array{string}) in combination with non-array (null) is not allowed. Reported in context of class ConstantsOfOffer.',
        ], $this->findings('ConstantsOfUsingClasses'));
    }

    public function testAUsingClassThatCannotReachTheCodeDoesNotCount(): void
    {
        static::assertSame([
            '15 voku.BooleanAnd',
            '15 voku.BooleanAndNode',
            '21 voku.BooleanOr',
            '21 voku.BooleanOrNode',
            '27 voku.BooleanAnd',
            '27 voku.BooleanAndNode',
            '27 voku.BooleanNot',
            '41 voku.Equal',
            '43 voku.Equal',
            '43 voku.Ternary',
        ], $this->linesAndIdentifiers('CodeOfAnInterface'));
    }

    /**
     * @requires PHP 8.0
     */
    public function testAnArmThatAUsingClassCannotReachDoesNotCount(): void
    {
        static::assertSame([
            '19 voku.Equal',
            '19 voku.Match',
            '21 voku.Equal',
            '21 voku.Match',
            '31 voku.Equal',
            '31 voku.Switch',
            '33 voku.Equal',
            '33 voku.Switch',
        ], $this->linesAndIdentifiers('CodeOfAnInterfaceInMatch'));
    }

    /**
     * @requires PHP 8.0
     */
    public function testEveryComparisonInAnArmHasItsOwnUsingClasses(): void
    {
        $findings = \array_filter($this->findings('ArmsOfAnInterface'), static function (string $finding): bool {
            return \preg_match('~^\d+ voku\.(?:Match|Switch) ~', $finding) === 1;
        });

        static::assertSame([
            '25 voku.Match Match_: Do not compare objects directly, DateTimeImmutable and 5 found.',
            '35 voku.Match Match_: Do not compare boolean and integer.',
            '46 voku.Switch Switch_: Do not compare boolean and integer.',
        ], \array_values($findings));
    }

    public function testAMagicClassStillReachesTheCodeBehindIsset(): void
    {
        /** @var PhpVersion $phpVersion */
        $phpVersion = self::getContainer()->getByType(PhpVersion::class);
        // `0 == 'foo'` is true in PHP 7, so the whole condition is not always false there
        $wholeCondition = $phpVersion->getVersionId() < 80000 ? [] : [
            // PHPStan takes `&&` for always false in the magic class, too
            '31 voku.BooleanAnd BooleanAnd: Condition between bool and false are always false. Reported in context of class CodeBehindIssetMagic.',
            '31 voku.BooleanAnd BooleanAnd: Condition between true and false are always false. Reported in context of class CodeBehindIssetDeclared.',
            '31 voku.BooleanAndNode BooleanAndNode: Condition between bool and false are always false. Reported in context of class CodeBehindIssetMagic.',
            '31 voku.BooleanAndNode BooleanAndNode: Condition between true and false are always false. Reported in context of class CodeBehindIssetDeclared.',
        ];

        static::assertSame(\array_merge($wholeCondition, [
            "51 voku.Equal Equal: Condition between 'foo' and int are falsy, please do not mix types.",
            "51 voku.Equal Equal: Possible insane comparison between 'foo' and int.",
        ]), $this->findings('CodeBehindIsset'));
    }

    public function testTextsAboutATruthValueAreOfOneKind(): void
    {
        static::assertSame([
            '15 voku.Identical Identical: Do not compare boolean and integer. Reported in context of class TruthValuesOfInvoice.',
            '15 voku.Identical Identical: Do not compare boolean and string. Reported in context of class TruthValuesOfOffer.',
            '21 voku.BooleanNot BooleanNot: Do not compare boolean and integer. Reported in context of class TruthValuesOfInvoice.',
            '21 voku.BooleanNot BooleanNot: Do not compare boolean and string. Reported in context of class TruthValuesOfOffer.',
            '21 voku.Identical Identical: Do not compare boolean and integer. Reported in context of class TruthValuesOfInvoice.',
            '21 voku.Identical Identical: Do not compare boolean and string. Reported in context of class TruthValuesOfOffer.',
            '28 voku.If If_: Non-empty array is never empty. Reported in context of class TruthValuesOfInvoice.',
            '28 voku.If If_: Use a function e.g. `count($foo) > 0` instead of `$foo`. Reported in context of class TruthValuesOfOffer.',
        ], $this->findings('TruthValuesOfUsingClasses'));
    }

    public function testOnlyTheConstantsThatDecideMustBeTheSame(): void
    {
        static::assertSame(\array_merge([
            '15 voku.BooleanAnd',
            '15 voku.BooleanAndNode',
            '21 voku.BooleanAnd',
            '21 voku.BooleanAndNode',
            '21 voku.BooleanNot',
            // only the comparisons with the driver, which is the same in every using class
            '29 voku.Identical',
            '30 voku.NotIdentical',
            '38 voku.Equal',
            '38 voku.Switch',
        ], $this->knowsTheOperandBefore() ? ['50 voku.BooleanAnd', '50 voku.BooleanAndNode'] : [], [
            '50 voku.Identical',
        ]), $this->linesAndIdentifiers('DecidingOperands'));
    }

    /**
     * PHPStan has no value left for a constant that the operand before excludes.
     */
    public function testAnOperandCanCheckTheConstantOfTheNextOne(): void
    {
        static::assertSame([
            '41 voku.BooleanAnd',
            '41 voku.BooleanAndNode',
            '42 voku.BooleanAnd',
            '42 voku.BooleanAndNode',
            '43 voku.BooleanAnd',
            '43 voku.BooleanAndNode',
        ], $this->linesAndIdentifiers('GuardedConstants'));
    }

    /**
     * @requires PHP 8.0
     */
    public function testAnArmCanCheckTheConstantThatItCompares(): void
    {
        static::assertSame([], $this->linesAndIdentifiers('GuardedConstantsInMatch'));
    }

    /**
     * Only the worker processes of a real run drop bytes that are not valid UTF-8, because they send JSON.
     */
    public function testConstantsCanDifferInBytesThatAreNotValidUtf8(): void
    {
        \exec(\sprintf(
            '%s %s analyse --configuration=%s --error-format=json --no-progress --memory-limit=1G 2>&1',
            \escapeshellarg(\PHP_BINARY),
            \escapeshellarg(\dirname(__DIR__) . '/vendor/bin/phpstan'),
            \escapeshellarg(self::FIXTURES . 'binary-constants.neon')
        ), $output);
        $report = \json_decode((string) \end($output), true);

        static::assertIsArray($report, \implode(\PHP_EOL, $output));
        static::assertSame(
            [['Identical: Insane comparison between \'\' and \'\'.', 18]],
            \array_map(static function (array $message): array {
                return [$message['message'], $message['line']];
            }, \array_merge([], ...\array_column($report['files'], 'messages')))
        );
    }

    public function testUsingClassesCanHaveDifferentReasonsForAFinding(): void
    {
        $firstLineOfTheTable = 53;
        $findings = \array_filter($this->findings('DifferentReasons'), static function (string $finding) use ($firstLineOfTheTable): bool {
            return (int) $finding < $firstLineOfTheTable;
        });

        static::assertSame([
            '15 voku.BooleanAnd BooleanAnd: Condition between bool and false are always false.',
            '15 voku.BooleanAndNode BooleanAndNode: Condition between bool and false are always false.',
            '21 voku.BooleanAnd BooleanAnd: Condition between bool and false are always false.',
            '21 voku.BooleanAndNode BooleanAndNode: Condition between bool and false are always false.',
            '22 voku.BooleanAnd BooleanAnd: Condition between bool and false are always false.',
            '22 voku.BooleanAndNode BooleanAndNode: Condition between bool and false are always false.',
            '35 voku.Greater Greater: array (array<int, int>) in combination with non-array (5) is not allowed. Reported in context of class DifferentReasonsOfArchive.',
            '35 voku.Greater Greater: string (string) in combination with non-string (5) is not allowed. Reported in context of class DifferentReasonsOfDraft.',
            '42 voku.Switch Switch_: Do not compare objects directly, DateTimeImmutable and bool found.',
            '52 voku.BooleanAnd BooleanAnd: Condition between bool and false are always false.',
            '52 voku.BooleanAndNode BooleanAndNode: Condition between bool and false are always false.',
        ], \array_values(\array_unique($findings)));
    }

    /**
     * @requires PHP 8.1
     */
    public function testEnumCasesAreConstants(): void
    {
        $case = 'EnumsOfUsingClassesStatus::';

        static::assertSame([
            '21 voku.Equal Equal: Do not compare objects directly, ' . $case . 'Active and ' . $case . 'Inactive found.',
            '21 voku.Equal Equal: Do not compare objects directly, ' . $case . 'Inactive and ' . $case . 'Active found.',
            '27 voku.Equal Equal: Condition between 1 and ' . $case . 'Archived are falsy, please do not mix types. Reported in context of class EnumsOfOffer.',
            '27 voku.Equal Equal: Condition between 1 and ' . $case . 'Inactive are falsy, please do not mix types. Reported in context of class EnumsOfInvoice.',
            '27 voku.Equal Equal: Do not compare objects directly, ' . $case . 'Archived and 1 found. Reported in context of class EnumsOfOffer.',
            '27 voku.Equal Equal: Do not compare objects directly, ' . $case . 'Inactive and 1 found. Reported in context of class EnumsOfInvoice.',
        ], $this->findings('EnumsOfUsingClasses'));
    }

    /**
     * @requires PHP 8.0
     */
    public function testEveryArmIsComparedOnItsOwn(): void
    {
        $findings = \array_filter($this->findings('ArmsOnOneLine'), static function (string $finding): bool {
            return \strpos($finding, 'Do not compare objects directly') !== false;
        });

        static::assertSame([
            '12 voku.Equal Equal: Do not compare objects directly, stdClass and 3 found.',
            '12 voku.Match Match_: Do not compare objects directly, stdClass and 3 found.',
            '18 voku.Equal Equal: Do not compare objects directly, stdClass and 3 found.',
            '18 voku.Switch Switch_: Do not compare objects directly, stdClass and 3 found.',
        ], \array_values($findings));
    }

    public function testAClassThatIsDeclaredTwiceCountsTwice(): void
    {
        static::assertSame([
            "24 voku.Equal Equal: Condition between 'foo' and int are falsy, please do not mix types.",
            "24 voku.Equal Equal: Possible insane comparison between 'foo' and int.",
        ], $this->findings('ClassDeclaredTwice'));
    }

    public function testCodeThatOnlyAChildClassReachesIsStillChecked(): void
    {
        static::assertSame([
            '15 voku.BooleanAnd',
            '15 voku.BooleanAndNode',
            '16 voku.Equal',
            '16 voku.Ternary',
        ], $this->linesAndIdentifiers('CodeOfAChildClass'));
    }

    /**
     * PHPStan only knows the result in ConstantsOfInvoice, so it reports nothing in the trait.
     */
    public function testOnlyTheDuplicateOfOneUsingClassIsHidden(): void
    {
        self::$config = 'no-duplicate-native-comparisons.neon';

        $findings = \array_filter($this->findings('ConstantsOfUsingClasses'), static function (string $finding): bool {
            return \strpos($finding, '56 ') === 0;
        });

        static::assertSame([
            "56 voku.Equal Equal: Condition between '7' and int are falsy, please do not mix types. Reported in context of class ConstantsOfOffer.",
            "56 voku.Ternary Ternary: Condition between '7' and int are falsy, please do not mix types. Reported in context of class ConstantsOfOffer.",
        ], \array_values($findings));
    }

    public function testDuplicatesOfNativeFindingsCanBeHiddenInATrait(): void
    {
        $duplicate = '45 voku.Equal Equal: Condition between 1 and 2 are falsy, please do not mix types.';
        static::assertContains($duplicate, $this->findings('UsingClassTrait', 'UsingClassUser', 'UsingClassGroup'));

        self::$config = 'no-duplicate-native-comparisons.neon';
        static::assertNotContains($duplicate, $this->findings('UsingClassTrait', 'UsingClassUser', 'UsingClassGroup'));
    }

    public function testCommentsInTheTraitIgnoreItsFindings(): void
    {
        foreach ($this->analyseFixtures(['EveryRuleTrait', 'EveryRuleConsumerOne', 'EveryRuleNullableConsumer']) as $error) {
            static::assertLessThan(75, $error->getLine(), $error->getMessage());
        }
    }

    /**
     * A fix would change the trait for all using classes.
     */
    public function testFindingsOfATraitHaveNoFix(): void
    {
        $lines = [];
        foreach ($this->analyseFixtures(['UnsafeAutofixTrait', 'UnsafeAutofixStrictConsumer']) as $error) {
            static::assertNull($error->getFixedErrorDiff());
            $lines[] = $error->getLine();
        }
        \sort($lines);

        static::assertSame([17, 29], $lines);
    }

    public function testAnAnonymousClassIsAUsingClassToo(): void
    {
        static::assertContains(
            '24 voku.Identical Identical: Insane comparison between 1 and 3.',
            $this->findings('UsingClassTrait', 'UsingClassAnonymous')
        );
        static::assertSame([], \array_values(\array_filter(
            $this->findings('UsingClassTrait', 'UsingClassAnonymous', 'UsingClassUser'),
            static function (string $finding): bool {
                return \strpos($finding, '24 ') === 0;
            }
        )));
    }

    /**
     * @return array<int, string>
     */
    private function findingsOfEveryRule(): array
    {
        return [
            '16 voku.If If_: Use a function e.g. `count($foo) > 0` instead of `$foo`.',
            '28 voku.ElseIf ElseIf_: Use a function e.g. `count($foo) > 0` instead of `$foo`.',
            '37 voku.BooleanNot BooleanNot: Use a function e.g. `count($foo) === 0` instead of `!$foo`.',
            '42 voku.BooleanAnd BooleanAnd: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
            '42 voku.BooleanAndNode BooleanAndNode: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
            '47 voku.BooleanOr BooleanOr: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
            '47 voku.BooleanOrNode BooleanOrNode: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
            "52 voku.Equal Equal: Condition between 'foo' and int are falsy, please do not mix types.",
            "52 voku.Equal Equal: Possible insane comparison between 'foo' and int.",
            "52 voku.Ternary Ternary: Condition between 'foo' and int are falsy, please do not mix types.",
            "52 voku.Ternary Ternary: Possible insane comparison between 'foo' and int.",
            "58 voku.Switch Switch_: Do not compare objects directly, stdClass and 'foo' found.",
            '58 voku.Switch Switch_: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
            "67 voku.Equal Equal: Condition between 'foo' and stdClass are falsy, please do not mix types.",
            "67 voku.Equal Equal: Do not compare objects directly, stdClass and 'foo' found.",
            '67 voku.Equal Equal: Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.',
            "67 voku.Equal Equal: string ('foo') in combination with non-string (stdClass) is not allowed.",
            '72 voku.Concat Concat: Do not compare objects directly, stdClass and string found.',
            '72 voku.Concat Concat: string (string) in combination with non-string (stdClass) is not allowed.',
        ];
    }

    /**
     * PHPStan 2.1.56 needs fibers, i.e. PHP 8.1, to give a rule for `$number === 1 && $number === 2` the type that
     * `$number` has in the second operand. Without them the rule has no finding for an `int`, not even outside of a trait.
     * PHPStan 2.4.1 has no such class any more and always knows the type.
     */
    private function knowsTheOperandBefore(): bool
    {
        $fiberResolver = 'PHPStan\Analyser\Fiber\FiberNodeScopeResolver';

        return !\class_exists($fiberResolver)
            || \is_a(self::getContainer()->getByType(NodeScopeResolver::class), $fiberResolver);
    }

    /**
     * @return array<int, string>
     */
    private function findings(string ...$fixtures): array
    {
        $findings = [];
        foreach ($this->analyseFixtures($fixtures) as $error) {
            static::assertSame($fixtures[0] . '.php', \basename($error->getFile()), 'A finding belongs to the trait.');

            $findings[] = $error->getLine() . ' ' . $error->getIdentifier() . ' ' . \str_replace(
                __NAMESPACE__ . '\\fixtures\\TraitContext\\',
                '',
                $error->getMessage() . ($error->getTip() === null ? '' : ' ' . $error->getTip())
            );
        }

        \sort($findings);

        return $findings;
    }

    /**
     * @return array<int, string>
     */
    private function linesAndIdentifiers(string $fixture): array
    {
        return \array_values(\array_unique(\array_map(static function (string $finding): string {
            return \implode(' ', \array_slice(\explode(' ', $finding), 0, 2));
        }, $this->findings($fixture))));
    }

    /**
     * @param array<int, string> $fixtures
     *
     * @return array<int, Error>
     */
    private function analyseFixtures(array $fixtures): array
    {
        /** @var FileHelper $fileHelper */
        $fileHelper = self::getContainer()->getByType(FileHelper::class);
        $files = [];
        foreach ($fixtures as $fixture) {
            $files[] = $fileHelper->normalizePath(self::FIXTURES . $fixture . '.php');
        }

        /** @var Analyser $analyser */
        $analyser = self::getContainer()->getByType(Analyser::class);
        /** @var AnalyserResultFinalizer $finalizer */
        $finalizer = self::getContainer()->getByType(AnalyserResultFinalizer::class);

        return \array_values(\array_filter(
            $finalizer->finalize($analyser->analyse($files, null, null, true), false, true)->getErrors(),
            static function (Error $error): bool {
                return \strpos((string) $error->getIdentifier(), 'voku.') === 0;
            }
        ));
    }
}
