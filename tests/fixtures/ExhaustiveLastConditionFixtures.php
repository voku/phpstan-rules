<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class ExhaustiveLastConditionFixtures
{
    public function complementaryLastElseIf(?int $value): string
    {
        if ($value !== null) {
            return 'value';
        } elseif ($value === null) {
            return 'null';
        }
    }

    /**
     * @param 'a'|'b' $value
     */
    public function lastMatchArm(string $value): int
    {
        return match (true) {
            $value === 'a' => 1,
            $value === 'b' => 2,
        };
    }

    /**
     * @param 'b' $value
     */
    public function alwaysTrueArmBeforeDefault(string $value): int
    {
        return match (true) {
            $value === 'b' => 1,
            default => 2,
        };
    }

    public function nullFirst(?\DateTimeImmutable $value): string
    {
        if ($value === null) {
            return 'null';
        } elseif ($value !== null) {
            return 'value';
        }
    }

    public function nullFirstInMatch(?int $value): int
    {
        return match (true) {
            $value === null => 1,
            $value !== null => 2,
        };
    }

    public function emptyStringFirst(string $value): string
    {
        if ($value === '') {
            return 'empty';
        } elseif ($value !== '') {
            return 'value';
        }
    }

    /**
     * @param 'none'|int $value
     */
    public function constantStringFirst($value): string
    {
        if ($value === 'none') {
            return 'none';
        } elseif ($value !== 'none') {
            return 'value';
        }
    }

    public function looseNullFirst(?string $value): string
    {
        if ($value == null) {
            return 'null';
        } elseif ($value != null) {
            return 'value';
        }
    }

    /**
     * @param 'auto'|bool $value
     */
    public function constantBeforeBoolean($value): string
    {
        if ($value === 'auto') {
            return 'auto';
        } elseif ($value !== 'auto') {
            return 'bool';
        }
    }

    /**
     * @param bool|int $value
     */
    public function integerBeforeBoolean($value): int
    {
        return match (true) {
            is_int($value) => 1,
            $value !== 1 => 2,
        };
    }

    /**
     * @param 'a'|'b' $value
     */
    public function alwaysFalseLastElseIf(string $value): string
    {
        if ($value === 'a') {
            return 'a';
        } elseif ($value === 'a') {
            return 'unreachable';
        }

        return 'b';
    }

    /**
     * @param 'a'|'b' $value
     */
    public function alwaysFalseLastMatchArm(string $value): int
    {
        return match (true) {
            $value === 'a' => 1,
            $value === 'a' => 2,
        };
    }

    public function lastArmOfMatchFalse(int $value): int
    {
        return match (false) {
            $value > 1 => 1,
            $value !== null => 2,
        };
    }

    /**
     * @param array{int, int}|null $pair
     */
    public function bareArray(?array $pair): int
    {
        if ($pair === null) {
            return 0;
        } elseif ($pair) {
            return 1;
        }
    }

    /**
     * @param array{int, int} $pair
     */
    public function bareArrayBeforeElse(array $pair, bool $flag): int
    {
        if ($flag) {
            return 0;
        } elseif ($pair) {
            return 1;
        } else {
            return 2;
        }
    }

    /**
     * @param array{int, int} $pair
     */
    public function negatedBareArray(array $pair, bool $flag): int
    {
        if ($flag) {
            return 0;
        } elseif (!$pair) {
            return 1;
        }

        return 2;
    }

    /**
     * @param non-empty-array<int, int> $values
     */
    public function adviceOnABareArray(array $values, bool $flag): int
    {
        if ($flag) {
            return 0;
        } elseif ($values) {
            return 1;
        }
    }

    /**
     * @param non-empty-array<int, int> $values
     */
    public function looseArrayComparison(array $values, bool $flag): int
    {
        if ($flag) {
            return 0;
        } elseif ($values != []) {
            return 1;
        }
    }
}
