<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPUnit\Framework\TestCase;

/**
 * RuleTestCase turns on PHPStan's bleeding edge, a normal analysis does not, and PHPStan compares array shapes
 * differently in the two. So this test runs the phpstan command as a user of the rules does.
 */
final class WithoutBleedingEdgeIntegrationTest extends TestCase
{
    public function testAnEmptyArrayAndAShapeThatIsNeverEmptyAreReported(): void
    {
        static::assertSame([
            '14 voku.Equal: Equal: Condition between array{a?: string, b?: int} and array{} is always false, please do not mix types.',
            '14 voku.Equal: Equal: Condition between array{} and non-empty-array{a?: string, b?: int} is always false, please do not mix types.',
        ], $this->findings());
    }

    /**
     * @return array<int, string>
     */
    private function findings(): array
    {
        $root = \dirname(__DIR__);
        $process = \proc_open(
            [\PHP_BINARY, $root . '/vendor/bin/phpstan', 'analyse', '--configuration=' . $root . '/tests/fixtures/WithoutBleedingEdge/phpstan.neon', '--error-format=json', '--no-progress', '--memory-limit=512M'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        static::assertIsResource($process);
        $output = (string) \stream_get_contents($pipes[1]);
        $problem = (string) \stream_get_contents($pipes[2]);
        \proc_close($process);

        $result = \json_decode($output, true);
        static::assertIsArray($result, $output . $problem);
        static::assertSame([], $result['errors']);
        $findings = [];
        foreach ($result['files'] as $file) {
            foreach ($file['messages'] as $message) {
                $findings[] = $message['line'] . ' ' . $message['identifier'] . ': ' . $message['message'];
            }
        }
        \sort($findings);

        return $findings;
    }
}
