<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\ComplexConditionRule;

/**
 * @extends RuleTestCase<ComplexConditionRule>
 */
final class ComplexConditionRuleTest extends RuleTestCase
{
    private const FIXTURE = __DIR__ . '/fixtures/ComplexConditionFixtures.php';

    private ?int $maxLogicalOperators = null;

    protected function getRule(): Rule
    {
        return $this->maxLogicalOperators === null
            ? new ComplexConditionRule()
            : new ComplexConditionRule($this->maxLogicalOperators);
    }

    public function testConditionsWithMoreThanThreeOperatorsAreReported(): void
    {
        $this->analyse([self::FIXTURE], [
            [self::message(4, 3), 14],
            [self::message(4, 3), 20],
            [self::message(4, 3), 22],
            [self::message(4, 3), 26],
            [self::message(4, 3), 33],
            [self::message(4, 3), 40],
            [self::message(5, 3), 40],
            [self::message(4, 3), 44],
            [self::message(4, 3), 45],
            [self::message(4, 3), 48],
            [self::message(4, 3), 53],
            [self::message(4, 3), 53],
            [self::message(4, 3), 58],
            [self::message(4, 3), 71],
            [self::message(4, 3), 80],
        ]);
    }

    public function testTheLimitCanBeChanged(): void
    {
        $this->maxLogicalOperators = 4;
        $this->analyse([self::FIXTURE], [
            [self::message(5, 4), 40],
        ]);
    }

    public function testNoConditionIsReportedAtTheLimit(): void
    {
        $this->maxLogicalOperators = 5;
        $this->analyse([self::FIXTURE], []);
    }

    /**
     * `analyse()` does not compare the identifier, but it is used in `@phpstan-ignore` and in baselines.
     */
    public function testIdentifier(): void
    {
        $identifiers = [];
        foreach ($this->gatherAnalyserErrors([self::FIXTURE]) as $error) {
            $identifiers[] = $error->getIdentifier();
        }

        static::assertSame(['voku.complexCondition'], \array_values(\array_unique($identifiers)));
    }

    private static function message(int $logicalOperators, int $maxLogicalOperators): string
    {
        return \sprintf(
            'Condition has %d logical operators, but at most %d are allowed. Give parts of it a name, e.g. with a variable or a method.',
            $logicalOperators,
            $maxLogicalOperators
        );
    }
}
