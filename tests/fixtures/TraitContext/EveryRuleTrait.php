<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Every condition and operator rule reports something here if `$items` is an array, `$number` an int and `$object` an
 * object, and nothing if they are a bool or a string.
 */
trait EveryRuleTrait
{
    public function basicIf(): int
    {
        $items = $this->items;
        if ($items) {
            return 1;
        }

        return 2;
    }

    public function basicElseIf(bool $flag): int
    {
        $items = $this->items;
        if ($flag) {
            return 1;
        } elseif ($items) {
            return 2;
        }

        return 3;
    }

    public function booleanNot(): bool
    {
        return !$this->items;
    }

    public function booleanAnd(bool $flag): bool
    {
        return $flag && $this->object;
    }

    public function booleanOr(bool $flag): bool
    {
        return $flag || $this->object;
    }

    public function ternary(): int
    {
        return $this->number == 'foo' ? 1 : 2;
    }

    public function switchCase(): int
    {
        switch ($this->object) {
            case 'foo':
                return 1;
        }

        return 2;
    }

    public function binaryOperator(): bool
    {
        return $this->object == 'foo';
    }

    public function assignmentOperator(string $text): string
    {
        $text .= $this->object;

        return $text;
    }

    // the first finding has the same text for all using classes, the second one differs in a type
    public function ignoredFindings(): bool
    {
        if (!$this->items) { // @phpstan-ignore voku.BooleanNot
            return true;
        }

        // @phpstan-ignore-next-line
        return $this->number == 'bar';
    }
}
