<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\ElseIfConditionBasicRule;
use voku\PHPStan\Rules\IfConditionBasicRule;
use voku\PHPStan\Rules\InlineVarWrongDelimiterRule;
use voku\PHPStan\Rules\NoRedundantInlineVarOnTypedPropertyRule;
use voku\PHPStan\Rules\NoRedundantScalarCastOnTypedPropertyRule;

/**
 * A fix is applied without anybody looking at the types again. It must therefore not be offered when
 * another using class of the same trait needs the original code, when only PHPDoc proves the type, or when
 * the value may come from somewhere else (`__get()`, no active session, an undefined variable).
 * The diagnostic itself stays in all cases.
 *
 * @extends RuleTestCase<Rule>
 */
final class UnsafeAutofixTest extends RuleTestCase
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
     * @return array<string, array{0: string, 1: list<string>, 2: list<int>}>
     */
    public function provideUnsafeFixes(): array
    {
        $trait = [
            __DIR__ . '/fixtures/TraitContext/UnsafeAutofixTrait.php',
            __DIR__ . '/fixtures/TraitContext/UnsafeAutofixStrictConsumer.php',
            __DIR__ . '/fixtures/TraitContext/UnsafeAutofixNullableConsumer.php',
        ];
        $phpDocOnly = [__DIR__ . '/fixtures/PhpDocOnlyAutofixFixtures.php'];

        return [
            'if in a trait' => ['IfConditionBasicRule', $trait, [17]],
            'elseif in a trait' => ['ElseIfConditionBasicRule', $trait, [29]],
            'cast in a trait' => ['NoRedundantScalarCastOnTypedPropertyRule', $trait, [38]],
            'inline @var in a trait' => ['NoRedundantInlineVarOnTypedPropertyRule', $trait, [44]],
            'if on a PHPDoc-only array' => ['IfConditionBasicRule', $phpDocOnly, [23, 33]],
            'if on a variable that may be undefined' => ['IfConditionBasicRule', [__DIR__ . '/fixtures/SessionAutofixFixtures.php'], [15, 25]],
            'elseif on a PHPDoc-only array' => ['ElseIfConditionBasicRule', $phpDocOnly, [47]],
            'cast on a PHPDoc-only receiver' => ['NoRedundantScalarCastOnTypedPropertyRule', $phpDocOnly, [59]],
            'cast of a property behind __get(), of a variable that may be undefined, of a non-object or of an ignored branch' => [
                'NoRedundantScalarCastOnTypedPropertyRule',
                [__DIR__ . '/fixtures/UnsafeCastFixFixtures.php'],
                [14, 22, 31, 45, 46, 47, 48, 49, 50, 51, 52, 53, 54, 55, 61, 69, 86, 96, 106, 117, 118, 119, 120, 121, 122, 123, 124],
            ],
            'inline @var on a PHPDoc-only receiver' => ['NoRedundantInlineVarOnTypedPropertyRule', $phpDocOnly, [68]],
        ];
    }

    /**
     * @dataProvider provideUnsafeFixes
     *
     * @param list<string> $fixtures
     * @param list<int>    $expectedLines
     */
    public function testUnsafeFixIsReportedButNotOffered(string $ruleName, array $fixtures, array $expectedLines): void
    {
        $this->ruleUnderTest = $this->createRule($ruleName);

        $lines = [];
        foreach ($this->gatherAnalyserErrors($fixtures) as $error) {
            $lines[(int) $error->getLine()] = true;

            // Fixability metadata is new in PHPStan 2.3.5.
            if (\method_exists($error, 'isFixable')) {
                static::assertFalse($error->isFixable(), 'Unsafe fix offered on line ' . $error->getLine());
            }
        }

        static::assertSame($expectedLines, \array_keys($lines), 'The diagnostic itself must stay.');
    }

    /**
     * The fix is only offered for the safe branches of the fixture.
     *
     * @requires PHP 8.0
     */
    public function testUnsafeCastFixIsNotOfferedForNullsafeAndMatch(): void
    {
        $this->ruleUnderTest = $this->createRule('NoRedundantScalarCastOnTypedPropertyRule');

        $unsafe = [
            19, 20, 21, 22, 41, 42, 43, 44, 45, 54, 67, 68, 69, 70, 71, 72, 73, 86, 107, 108, 109,
            191, 192, 193, 194, 195, 196, 235, 236, 255, 256, 257, 267,
            286, 287, 288, 289, 290, 303, 341, 342, 355, 364, 373, 382, 390, 395,
        ];
        $safe = [
            121, 122, 123, 124, 125, 126, 127, 128, 129, 130, 131, 132, 133, 134, 135, 136, 148, 149, 150, 165, 168,
            221, 222, 223, 238, 311, 316, 321, 326,
        ];

        $lines = [];
        $fixable = [];
        foreach ($this->gatherAnalyserErrors([__DIR__ . '/fixtures/UnsafeCastFixFixtures80.php']) as $error) {
            $lines[] = $error->getLine();
            if (\method_exists($error, 'isFixable') && $error->isFixable()) {
                $fixable[] = $error->getLine();
            }
        }

        // PHPStan 2.1 reports them in another order
        \sort($lines);
        \sort($fixable);

        $expected = \array_merge($unsafe, $safe);
        \sort($expected);

        static::assertSame($expected, $lines, 'The diagnostic itself must stay.');
        static::assertSame(\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode') ? $safe : [], $fixable);
    }

    /**
     * An interface may declare a wider property than the class that PHPDoc names.
     *
     * @requires PHP 8.4
     */
    public function testCastFixNeedsTheNativePropertyType(): void
    {
        $this->ruleUnderTest = $this->createRule('NoRedundantScalarCastOnTypedPropertyRule');

        $fixable = [];
        foreach ($this->gatherAnalyserErrors([__DIR__ . '/fixtures/UnsafeCastFixFixtures84.php']) as $error) {
            $fixable[(int) $error->getLine()] = \method_exists($error, 'isFixable') && $error->isFixable();
        }

        static::assertSame([14, 19], \array_keys($fixable), 'The diagnostic itself must stay.');
        static::assertFalse($fixable[14]);
        static::assertSame(\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode'), $fixable[19]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public function provideFixedFixtures(): array
    {
        return [
            'array in if' => ['IfConditionBasicRule', 'IfArrayTruthinessFixFixtures'],
            'array in elseif' => ['ElseIfConditionBasicRule', 'ElseIfArrayTruthinessFixFixtures'],
            'comment delimiter' => ['InlineVarWrongDelimiterRule', 'InlineVarFixtures'],
        ];
    }

    /**
     * @dataProvider provideFixedFixtures
     */
    public function testAutofixIsIdempotent(string $ruleName, string $fixture): void
    {
        if (!\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode')) {
            static::markTestSkipped('PHPStan before 2.3.5 cannot execute rule fixes.');
        }

        $this->ruleUnderTest = $this->createRule($ruleName);

        // the fixed output is a fixed point: a second fix pass must not change it
        $this->fix(__DIR__ . '/fixtures/' . $fixture . '.php.fixed', __DIR__ . '/fixtures/' . $fixture . '.php.fixed');
    }

    private function createRule(string $ruleName): Rule
    {
        switch ($ruleName) {
            case 'IfConditionBasicRule':
                return new IfConditionBasicRule([]);
            case 'ElseIfConditionBasicRule':
                return new ElseIfConditionBasicRule([]);
            case 'InlineVarWrongDelimiterRule':
                return new InlineVarWrongDelimiterRule();
            case 'NoRedundantScalarCastOnTypedPropertyRule':
                return new NoRedundantScalarCastOnTypedPropertyRule();
            case 'NoRedundantInlineVarOnTypedPropertyRule':
                return new NoRedundantInlineVarOnTypedPropertyRule(self::getContainer()->getByType(\PHPStan\Type\FileTypeMapper::class));
        }

        throw new \LogicException('Unknown rule: ' . $ruleName);
    }
}
