<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * Error: the arm is still compared with the subject, but `??` and `??=` in the result are no comparison.
 *
 * @param array{mode?: 'strict'} $options
 */
function matchWithCoalesce(bool $flag, array $options, ?\stdClass $object, \stdClass $default): int
{
    $found = match (true) {
        $flag => $object ?? $default,
        default => $object ??= $default,
    };

    return match ($flag) {
        $options['mode'] ?? 'strict' => 1,
        $options['mode'] ??= 'strict' => 2,
        default => $found === $default ? 3 : 4,
    };
}

/**
 * Error: the same for an object.
 */
function matchOnAnObjectWithCoalesceArm(\stdClass $subject, ?string $text): int
{
    return match ($subject) {
        $text ??= 'strict' => 1,
        default => 2,
    };
}
