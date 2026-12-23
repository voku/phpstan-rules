<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\NoRedundantScalarCastOnTypedPropertyRule;

/**
 * @extends RuleTestCase<NoRedundantScalarCastOnTypedPropertyRule>
 */
final class NoRedundantScalarCastOnTypedPropertyRuleTest extends RuleTestCase
{
    private const TIP = "\n    💡 Read the property directly; keep casts for sources without a native scalar type.";

    protected function getRule(): Rule
    {
        return new NoRedundantScalarCastOnTypedPropertyRule();
    }

    public function testCastToTheNativePropertyTypeIsReported(): void
    {
        $this->analyse([__DIR__ . '/fixtures/RedundantScalarCastFixtures.php'], [
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 32],
            ['Redundant (string) cast: the property is already typed as string.' . self::TIP, 33],
            ['Redundant (bool) cast: the property is already typed as bool.' . self::TIP, 34],
            ['Redundant (float) cast: the property is already typed as float.' . self::TIP, 35],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 36],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 41],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 62],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 63],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 64],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 65],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 66],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 67],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 68],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 69],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 70],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 88],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 89],
            ['Redundant (int) cast: the property is already typed as int.' . self::TIP, 90],
        ]);
    }

    public function testAutofixKeepsCastsWithComments(): void
    {
        if (!\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode')) {
            static::markTestSkipped('PHPStan before 2.3.5 cannot execute rule fixes.');
        }

        $this->fix(__DIR__ . '/fixtures/RedundantScalarCastFixtures.php', __DIR__ . '/fixtures/RedundantScalarCastFixtures.php.fixed');
    }

    public function testAutofixIsIdempotent(): void
    {
        if (!\method_exists(\PHPStan\Rules\RuleErrorBuilder::class, 'removeNode')) {
            static::markTestSkipped('PHPStan before 2.3.5 cannot execute rule fixes.');
        }

        // the fixed output is a fixed point: a second fix pass must not change it
        $this->fix(__DIR__ . '/fixtures/RedundantScalarCastFixtures.php.fixed', __DIR__ . '/fixtures/RedundantScalarCastFixtures.php.fixed');
    }
}
