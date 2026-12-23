<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test;

use PHPStan\Analyser\Analyser;
use PHPStan\Analyser\AnalyserResultFinalizer;
use PHPStan\File\FileHelper;
use PHPStan\Testing\PHPStanTestCase;

/**
 * `rules.neon` has to pass PHPStan's `reportAlwaysTrueInLastCondition` to every rule that needs it. The
 * constructor default is `true`, so a forgotten argument would report in every project by default.
 */
final class LastConditionConfigurationTest extends PHPStanTestCase
{
    /**
     * @return array<int, string>
     */
    public static function getAdditionalConfigFiles(): array
    {
        return [
            \dirname(__DIR__) . '/rules.neon',
        ];
    }

    /**
     * @requires PHP >= 8.0
     */
    public function testAlwaysTrueLastConditionIsSilentWithTheShippedConfiguration(): void
    {
        /** @var FileHelper $fileHelper */
        $fileHelper = self::getContainer()->getByType(FileHelper::class);
        /** @var Analyser $analyser */
        $analyser = self::getContainer()->getByType(Analyser::class);
        /** @var AnalyserResultFinalizer $finalizer */
        $finalizer = self::getContainer()->getByType(AnalyserResultFinalizer::class);

        $result = $analyser->analyse(
            [$fileHelper->normalizePath(__DIR__ . '/fixtures/ExhaustiveLastConditionFixtures.php')],
            null,
            null,
            true
        );

        $lines = [];
        foreach ($finalizer->finalize($result, false, true)->getErrors() as $error) {
            if (\strpos((string) $error->getIdentifier(), 'voku.') === 0) {
                $lines[(int) $error->getLine()] = true;
            }
        }
        \ksort($lines);

        // An arm before `default`, conditions that never match, an elseif before `else`, and advice.
        static::assertSame([35, 117, 131, 139, 162, 176, 190], \array_keys($lines));
    }
}
