<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * One function per comparison, because PHPStan narrows the type after an `if`.
 */
final class ArrayShapeComparisonFixtures
{
    /**
     * Error, but not always false: `[] == false`
     *
     * @param array{a?: string} $optional
     */
    public function mayBeEmptyAndFalse(array $optional): void
    {
        if ($optional == false) {
            // ...
        }
    }

    /**
     * Error, but not always false: `['a' => 'x'] == true`
     *
     * @param array{a?: string} $optional
     */
    public function mayBeEmptyAndTrue(array $optional): void
    {
        if (true == $optional) {
            // ...
        }
    }

    /**
     * Error, but not always true: `[] != null` is false
     *
     * @param array{a?: string, b?: int} $optional
     */
    public function mayBeEmptyAndNull(array $optional): void
    {
        if ($optional != null) {
            // ...
        }
    }

    /**
     * OK
     *
     * @param array{a?: string} $optional
     */
    public function mayBeEmptyAndEmptyArray(array $optional): void
    {
        if ($optional == []) {
            // ...
        }
    }

    /**
     * OK
     *
     * @param array{a: string} $shape
     */
    public function twoArrays(array $shape): void
    {
        if ($shape == ['a' => 'x']) {
            // ...
        }
    }

    /**
     * OK: `['a' => 1] == ['a' => '1']`
     *
     * @param array{a: string} $shape
     */
    public function twoArraysWithOtherTypes(array $shape): void
    {
        if (['a' => 1] != $shape) {
            // ...
        }
    }

    /**
     * OK: an array can be a callable
     *
     * @param array{0?: class-string, 1?: string} $shape
     */
    public function arrayAndCallable(array $shape, callable $callable): void
    {
        if ($shape == $callable) {
            // ...
        }
    }

    /**
     * Error: always true, because the shape is not empty here
     *
     * @param array{a?: string, b?: int} $optional
     */
    public function isNotEmpty(array $optional): void
    {
        if (\count($optional) === 0) {
            return;
        }

        if ($optional == true) {
            // ...
        }
    }

    /**
     * OK: PHPStan takes this for unreachable, so the type of the name says nothing
     *
     * @param array{a: string} $shape
     */
    public function isUnreachable(array $shape, string $name): void
    {
        if (!\is_string($name)) {
            if ($shape == $name) {
                // ...
            }
        }
    }
}
