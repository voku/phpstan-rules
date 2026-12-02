<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\InlineVarWrongDelimiterRule;

/**
 * @extends RuleTestCase<InlineVarWrongDelimiterRule>
 */
final class InlineVarWrongDelimiterRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new InlineVarWrongDelimiterRule();
    }

    public function testSingleStarVarCommentIsReported(): void
    {
        $this->analyse([__DIR__ . '/fixtures/InlineVarFixtures.php'], [
            [
                'Inline @var/@phpstan-var cast must use a PHPDoc comment (/** @var Type $var */), not a plain block comment (/* @var Type $var */) -- PHPStan silently ignores the latter.
    💡 Change the leading "/*" to "/**" so PHPStan actually recognizes the cast.',
                17,
            ],
            [
                'Inline @var/@phpstan-var cast must use a PHPDoc comment (/** @var Type $var */), not a plain block comment (/* @var Type $var */) -- PHPStan silently ignores the latter.
    💡 Change the leading "/*" to "/**" so PHPStan actually recognizes the cast.',
                20,
            ],
            [
                'Inline @var/@phpstan-var cast must use a PHPDoc comment (/** @var Type $var */), not a plain block comment (/* @var Type $var */) -- PHPStan silently ignores the latter.
    💡 Change the leading "/*" to "/**" so PHPStan actually recognizes the cast.',
                26,
            ],
        ]);
    }

    public function testAutofix(): void
    {
        if (!\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode')) {
            static::markTestSkipped('PHPStan before 2.3.5 cannot execute rule fixes.');
        }

        $this->fix(__DIR__ . '/fixtures/InlineVarFixtures.php', __DIR__ . '/fixtures/InlineVarFixtures.php.fixed');
    }
}
