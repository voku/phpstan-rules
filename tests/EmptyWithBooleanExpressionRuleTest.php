<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\EmptyWithBooleanExpressionRule;

/**
 * @extends RuleTestCase<EmptyWithBooleanExpressionRule>
 */
final class EmptyWithBooleanExpressionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new EmptyWithBooleanExpressionRule();
    }

    public function testBooleanExpressionInsideEmptyIsReported(): void
    {
        $this->analyse([__DIR__ . '/fixtures/EmptyWithBooleanExpressionFixtures.php'], [
            [
                'empty() wraps a && / || expression and only checks its boolean result: this is probably a typo, e.g. empty($a) && empty($b) was meant.',
                9,
            ],
            [
                'empty() wraps a && / || expression and only checks its boolean result: this is probably a typo, e.g. empty($a) && empty($b) was meant.',
                13,
            ],
        ]);
    }
}
