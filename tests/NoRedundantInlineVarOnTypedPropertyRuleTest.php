<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\NoRedundantInlineVarOnTypedPropertyRule;

/**
 * @extends RuleTestCase<NoRedundantInlineVarOnTypedPropertyRule>
 */
final class NoRedundantInlineVarOnTypedPropertyRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoRedundantInlineVarOnTypedPropertyRule(self::getContainer()->getByType(\PHPStan\Type\FileTypeMapper::class));
    }

    public function testRestatedPropertyTypeIsReported(): void
    {
        $this->analyse([__DIR__ . '/fixtures/RedundantVarFixtures.php'], [
            [
                'Inline @var for $id is redundant: the property is already typed as int<1, max>.
    💡 Remove the inline @var (and any cast that only re-widens the property type) and read the property directly.',
                12,
            ],
            [
                'Inline @var for $status is redundant: the property is already typed as int<0, 2>.
    💡 Remove the inline @var (and any cast that only re-widens the property type) and read the property directly.',
                16,
            ],
            [
                'Inline @var for $documented is redundant: the property is already typed as int<1, max>.
    💡 Remove the inline @var (and any cast that only re-widens the property type) and read the property directly.',
                26,
            ],
        ]);
    }

    /**
     * `mixed` is only a native type if it is written in the declaration; PHPStan also uses it for "no type".
     *
     * @requires PHP 8.0
     */
    public function testAutofixIsOfferedForANativeMixedProperty(): void
    {
        $fixable = [];
        foreach ($this->gatherAnalyserErrors([__DIR__ . '/fixtures/RedundantMixedVarFixtures.php']) as $error) {
            // Fixability metadata is new in PHPStan 2.3.5.
            $fixable[(int) $error->getLine()] = \method_exists($error, 'isFixable') && $error->isFixable();
        }

        static::assertSame([21, 29, 37, 45, 56, 65, 79], \array_keys($fixable));
        if (\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode')) {
            static::assertSame([21 => true, 29 => false, 37 => true, 45 => true, 56 => false, 65 => true, 79 => false], $fixable);
        }
    }

    public function testAutofix(): void
    {
        if (!\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode')) {
            static::markTestSkipped('PHPStan before 2.3.5 cannot execute rule fixes.');
        }

        $this->fix(__DIR__ . '/fixtures/RedundantVarFixtures.php', __DIR__ . '/fixtures/RedundantVarFixtures.php.fixed');
    }

    public function testAutofixIsIdempotent(): void
    {
        if (!\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode')) {
            static::markTestSkipped('PHPStan before 2.3.5 cannot execute rule fixes.');
        }

        // the fixed output is a fixed point: a second fix pass must not change it
        $this->fix(__DIR__ . '/fixtures/RedundantVarFixtures.php.fixed', __DIR__ . '/fixtures/RedundantVarFixtures.php.fixed');
    }
}
