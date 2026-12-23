<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\NoLossyFloatToIntRule;

/**
 * @extends RuleTestCase<NoLossyFloatToIntRule>
 */
final class NoLossyFloatToIntRuleTest extends RuleTestCase
{
    private const MESSAGE = "Lossy float-to-int conversion: the fractional digits are truncated.\n    💡 Keep the float, or make the rounding explicit with round(), floor() or ceil().";

    protected function getRule(): Rule
    {
        return new NoLossyFloatToIntRule(self::getContainer()->getByType(ReflectionProvider::class));
    }

    public function testFloatToIntConversionIsReported(): void
    {
        $this->analyse([__DIR__ . '/fixtures/LossyFloatToIntFixtures.php'], [
            [self::MESSAGE, 16],
            [self::MESSAGE, 17],
            [self::MESSAGE, 18],
            [self::MESSAGE, 19],
        ]);
    }

    public function testWholeNumberConstantsAreNotLossy(): void
    {
        $this->analyse([__DIR__ . '/fixtures/LossyFloatToIntConstants.php'], [
            [self::MESSAGE, 28],
            [self::MESSAGE, 29],
            [self::MESSAGE, 30],
            [self::MESSAGE, 31],
            [self::MESSAGE, 32],
            [self::MESSAGE, 33],
            [self::MESSAGE, 34],
        ]);
    }
}
