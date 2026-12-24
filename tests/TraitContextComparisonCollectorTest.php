<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Testing\RuleTestCase;
use voku\PHPStan\Rules\IfConditionBasicRule;
use voku\PHPStan\Rules\TraitContextComparisonCollector;

/**
 * PHPStan can read the collected data from a result cache that was written in another directory, e.g. in a CI job or after
 * the project was moved. So the data must not contain the path of a file.
 *
 * @extends RuleTestCase<Rule<CollectedDataNode>>
 */
final class TraitContextComparisonCollectorTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new
        /**
         * @implements Rule<CollectedDataNode>
         */
        class() implements Rule {
            public function getNodeType(): string
            {
                return CollectedDataNode::class;
            }

            public function processNode(Node $node, Scope $scope): array
            {
                return [
                    RuleErrorBuilder::message((string) \json_encode(\array_values($node->get(TraitContextComparisonCollector::class))))
                        ->identifier('voku.test')
                        ->build(),
                ];
            }
        };
    }

    protected function getCollectors(): array
    {
        return [new TraitContextComparisonCollector([new IfConditionBasicRule([], $this->createReflectionProvider())])];
    }

    public function testCollectedDataContainsNoPath(): void
    {
        $data = '';
        foreach ($this->gatherAnalyserErrors([
            __DIR__ . '/fixtures/TraitContext/EveryRuleTrait.php',
            __DIR__ . '/fixtures/TraitContext/EveryRuleConsumerOne.php',
        ]) as $error) {
            $data .= $error->getMessage();
        }

        static::assertStringContainsString('instead of `$foo`', $data);
        static::assertStringNotContainsString('.php', $data);
    }
}
