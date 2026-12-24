<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

// OK: `??` and `??=` choose a value, they do not compare the two
final class CoalesceFixtures
{
    private ?\ArrayObject $cache = null;

    /**
     * @param array<string>|null           $list
     * @param array{mode?: 'strict', on?: bool} $options
     * @param array<string, bool>          $flags
     */
    public function values(?\ArrayObject $object, ?string $text, ?array $list, ?bool $flag, ?int $number, array $options, array $flags): void
    {
        echo $flags['debug'] ?? 'default';
        echo $flags['debug'] ?? 0;
        echo $options['mode'] ?? false;

        $this->cache ??= new \ArrayObject();
        $object ??= new \ArrayObject();
        $text ??= 1;
        $list ??= 'none';
        $flag ??= 'unknown';
        $number ??= '';
        $options['mode'] ??= false;
        $flags['cached'] ??= 0;
    }

    /**
     * @param array{mode?: 'strict'} $options
     */
    public function conditions(array $options, ?\stdClass $object): int
    {
        if (!($options['mode'] ?? false)) {
            return 1;
        }

        if ($object ??= $this->create()) {
            return 2;
        }

        return 3;
    }

    /**
     * @param array{mode?: 'strict'} $options
     */
    public function ternary(array $options): int
    {
        return ($options['mode'] ?? false) ? 1 : 2;
    }

    /**
     * @param array{mode?: 'strict'} $options
     */
    public function condition(array $options): int
    {
        if ($options['mode'] ?? false) {
            return 1;
        }

        return 2;
    }

    private function create(): ?\stdClass
    {
        return null;
    }
}

/**
 * Error: the arm is still compared with the subject.
 *
 * @param array{mode?: 'strict'} $options
 */
function switchWithCoalesceArm(bool $flag, array $options): int
{
    switch ($flag) {
        case $options['mode'] ?? 'strict':
            return 1;
        case $options['mode'] ??= 'strict':
            return 2;
    }

    return 3;
}

/**
 * Error: the same for an object.
 */
function switchOnAnObjectWithCoalesceArm(\stdClass $subject, ?string $text): int
{
    switch ($subject) {
        case $text ??= 'strict':
            return 1;
    }

    return 2;
}

// Error: only the coalesce itself is no comparison
function insideCoalesce(?int $number, ?bool $flag): void
{
    $flag ??= 5 === $number;
    $flag ?? 5 === $number;
    $number ??= $other = 5;
}
