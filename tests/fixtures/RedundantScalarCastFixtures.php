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
}
