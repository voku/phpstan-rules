<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * The PHP 8.5+ half of ValidCodeFixtures. Only PHPStan's parser reads this file, PHP never loads it.
 *
 * `$value |> $callable` is a call, not a comparison of a value with a callable.
 *
 * Nothing in this file may produce an error for any of the shipped rules.
 */
final class ValidCodeFixtures85
{
    /**
     * @param array<int, string> $list
     */
    public function pipesAreCalls(string $text, array $list, \DateTimeImmutable $date): int
    {
        $trimmed = $text |> trim(...) |> strtoupper(...);
        $count = $list |> count(...);
        $timestamp = $date |> $this->timestamp(...);

        return $count + $timestamp + strlen($trimmed);
    }

    // One condition per method: PHPStan remembers call results, a second check would be "always true".

    public function pipesInIf(string $text, \DateTimeImmutable $date): int
    {
        if ($date |> $this->isRecent(...)) {
            return 1;
        } elseif ($text |> ctype_digit(...)) {
            return 2;
        }

        return 3;
    }

    public function pipesInBooleanNot(\DateTimeImmutable $date): int
    {
        if (!($date |> $this->isRecent(...))) {
            return 1;
        }

        return 2;
    }

    public function pipesInBooleanAnd(string $text, \DateTimeImmutable $date): int
    {
        if (($date |> $this->isRecent(...)) && ($text |> ctype_digit(...))) {
            return 1;
        }

        return 2;
    }

    public function pipesInBooleanOr(string $text, \DateTimeImmutable $date): int
    {
        if (($date |> $this->isRecent(...)) || ($text |> ctype_digit(...))) {
            return 1;
        }

        return 2;
    }

    /**
     * @param array<int, string> $list
     */
    public function pipesInTernary(array $list): int
    {
        return ($list |> array_is_list(...)) ? 1 : 2;
    }

    public function pipesInSwitch(string $text, \DateTimeImmutable $date): int
    {
        switch (true) {
            case $date |> $this->isRecent(...):
                return 1;
            case $text |> ctype_digit(...):
                return 2;
        }

        return 3;
    }

    public function pipesInMatch(string $text, \DateTimeImmutable $date): int
    {
        return match (true) {
            $date |> $this->isRecent(...) => 1,
            $text |> ctype_digit(...) => 2,
            default => 3,
        };
    }

    public function pipesInEnumMatch(string $text, MatchTestStatus $status): int
    {
        if ($status === MatchTestStatus::Active) {
            return 1;
        }

        return match ($status) {
            $text |> MatchTestStatus::from(...) => 2,
            default => 3,
        };
    }

    /**
     * @return list<int>
     */
    public function pipesExpressRounding(float $price): array
    {
        return [
            $price |> round(...) |> intval(...),
            (int) ($price |> floor(...)),
            intval($price * 100 |> ceil(...)),
        ];
    }

    /**
     * @param \Closure(string): string $normalize
     */
    public function pipesAreNotYodaConditions(string $text, \Closure $normalize): bool
    {
        return ('abc' |> $normalize) === $text;
    }

    private function timestamp(\DateTimeImmutable $date): int
    {
        return $date->getTimestamp();
    }

    private function isRecent(\DateTimeImmutable $date): bool
    {
        return $date->getTimestamp() > 1700000000;
    }
}
