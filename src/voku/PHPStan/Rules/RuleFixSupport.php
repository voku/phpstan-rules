<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules;

use PHPStan\Rules\RuleErrorBuilder;

/**
 * Rule fixes (`fixNode()`) only execute on PHPStan >= 2.3.5, which also introduced `removeNode()`.
 *
 * Kept outside the rule classes: PHPStan reports runtime reflection inside a Rule
 * (phpstanApi.runtimeReflection), and method_exists() is "always true" when analysed against 2.3.5.
 *
 * @internal
 */
final class RuleFixSupport
{
    public static function isAvailable(): bool
    {
        return (new \ReflectionClass(RuleErrorBuilder::class))->hasMethod('removeNode');
    }
}
