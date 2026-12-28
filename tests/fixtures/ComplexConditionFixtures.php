<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class ComplexConditionFixtures
{
    /**
     * @param list<int> $list
     */
    public function reported(bool $a, bool $b, bool $c, array $list): int
    {
        if ($a && $b && $c && $a && $b) {
            return 1;
        }

        if ($a) {
            return 2;
        } elseif ($a && $b || $c && !($a || $b)) {
            return 3;
        } else if ($a and $b or $c xor $a and $b) {
            return 4;
        }

        while ($a && $b && $this->is($a && $b && $c)) {
            $a = false;
        }

        do {
            $b = false;
        } while (
            $a
            && $b
            && $c
            && $a
            && $b
        );

        for ($i = 0; $a && $b && $c && $a && $b, $i < 3, $a || $b || $c || $a || $b || $c; ++$i) {
            $c = false;
        }

        $x = $a || $b || $c || $a || $b ? 1 : 2;
        $x += ($a || $b || $c || $a || $b) ?: 1;

        // the nested ternary counts, too
        if ($a && ($b && $c && $a ? $b : $c || $a)) {
            return $x;
        }

        // both conditions
        if (($a && $b && $c && $a && $b ? $a : $b) === true) {
            return 5;
        }

        // the arguments of an anonymous class count, but not its code
        if ((new class($a && $b && $c && $a && $b) {
            /** @var bool */
            public $value;

            public function __construct(bool $value)
            {
                $this->value = $value && $value && $value;
            }
        })->value) {
            return 6;
        }

        // a match in the condition counts
        if (match (true) {
            $a && $b, $b && $c => true,
            default => $a || $b || $c,
        }) {
            return 7;
        }

        // only the condition in the closure
        if ($a && \array_filter($list, static function (int $i) use ($a, $b): bool {
            if ($a && $b && $a && $b && $i > 0) {
                return true;
            }

            return false;
        }) !== []) {
            return 8;
        }

        return 9;
    }

    /**
     * @param list<int> $list
     */
    public function valid(bool $a, bool $b, bool $c, int $flags, array $list): bool
    {
        if ($a && $b && $c && $a) {
            return true;
        }

        // comparisons, "!", "??", "&" and "|" do not count
        if ($a && !$b || $flags > 1 && ($flags & 1 | 2) !== ($list[0] ?? $list[1] ?? 1)) {
            return false;
        }

        // the code in functions does not count
        if ($a && $b && $c && \array_filter($list, static fn (int $i): bool => $a && $b && $i > 0) !== []) {
            return true;
        }

        // each condition of "for" is checked on its own
        for ($i = 0; $a && $b && $c, $i < 3 && $a && $b; ++$i) {
            $a = false;
        }

        // only the condition of a ternary, not its branches
        $x = $a ? $a && $b && $c && $a && $b : $b;

        // no conditions
        $named = $a && $b && $c && $a && $x;
        $this->is($a && $b && $c && $a && $b);

        switch ($a && $b && $c && $a && $b) {
            case $a || $b || $c || $a || $b:
                break;
        }

        $y = match (true) {
            $a && $b && $c && $a && $b => 1,
            default => 2,
        };

        return $named && $a && $b && $c && $y === 1;
    }

    private function is(bool $value): bool
    {
        return $value;
    }
}
