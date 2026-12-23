<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class RedundantScalarCastFixtures
{
    public int $number = 1;

    public string $text = 'x';

    public bool $flag = true;

    public float $decimal = 1.0;

    public ?int $nullable = null;

    /**
     * @var int PHPDoc only: may hold "123" at runtime, the cast still converts
     */
    public $docOnly = 1;

    public static int $staticNumber = 2;

    /**
     * @return list<mixed>
     */
    public function values(): array
    {
        return [
            (int) $this->number, // ERROR
            (string) $this->text, // ERROR
            (bool) $this->flag, // ERROR
            (float) $this->decimal, // ERROR
            (int) self::$staticNumber, // ERROR
            (int) $this->nullable,
            (string) $this->number,
            (float) $this->number,
            (int) $this->docOnly,
            (int) /* keep this comment */ $this->number, // ERROR, but no autofix
        ];
    }

    public function first(callable $filter): self
    {
        return $filter($this) ? $this : new self();
    }

    /**
     * The value is not read from the variables of a nested function, and `??` handles an undefined variable.
     *
     * @return list<int>
     */
    public function receiversWithOtherVariables(bool $flag): array
    {
        if ($flag) {
            $other = $this;
        }

        return [
            (int) $this->first(static fn (self $row): bool => $row->flag)->number, // ERROR
            (int) $this->first(static function (self $row): bool { return $row->flag; })->number, // ERROR
            (int) $this->first($other ?? 'is_object')->number, // ERROR
            (int) ($copy = $this)->number, // ERROR
            (int) ($other ?? $this)->number, // ERROR
            (int) ($flag ? $this : new self())->number, // ERROR
            (int) (fn () => $this)()->number, // ERROR
            (int) (fn (): self => $other)()->number, // ERROR
            (int) (function (): self { $row = new self(); return $row; })()->number, // ERROR
        ];
    }

    /**
     * @param mixed                   $row
     * @param array<int|string, self> $rows
     *
     * @return list<int>
     */
    public function receiversProvenAtRuntime($row, array $rows): array
    {
        $found = false;
        if ($rows !== []) {
            $found = new self();
        }

        return [
            $found !== false ? (int) $found->number : 0, // ERROR
            $row->owner instanceof self ? (int) $row->owner->number : 0, // ERROR
            isset($rows['first']) && $rows['first'] instanceof self ? (int) $rows['first']->number : 0, // ERROR
        ];
    }
}
