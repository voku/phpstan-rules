<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Only CodeOfAnInterfaceGroup is \Countable, so only it can reach the code behind `$this instanceof \Countable`.
 */
trait CodeOfAnInterface
{
    // error
    public function operandOfAnd(): bool
    {
        return $this instanceof \Countable && $this->owner();
    }

    // error
    public function operandOfOr(): bool
    {
        return !$this instanceof \Countable || $this->owner();
    }

    // error
    public function negatedOperand(): int
    {
        return !($this instanceof \Countable && $this->owner()) ? 1 : 2;
    }

    // error
    public function staticClosures(): array
    {
        if (!$this instanceof \Countable) {
            return [];
        }

        $owner = $this->owner();

        return [
            static function () use ($owner): bool {
                return $owner == 'foo';
            },
            static fn (): array => \array_map(static fn (): int => $owner == 'foo' ? 1 : 2, [1]),
        ];
    }

    // no error: every using class gets here, and only one of them returns an object
    public function everyUsingClass(): bool
    {
        return $this->name() == 5 && $this instanceof \Countable;
    }

    // no error
    public function staticClosureOfEveryUsingClass(): \Closure
    {
        $name = $this->name();

        return static fn (): bool => $name == 5;
    }
}

final class CodeOfAnInterfaceGroup implements \Countable
{
    use CodeOfAnInterface;

    public function owner(): \stdClass
    {
        return new \stdClass();
    }

    public function name(): \stdClass
    {
        return new \stdClass();
    }

    public function count(): int
    {
        return 0;
    }
}

// not final, so a child class may be \Countable
class CodeOfAnInterfaceUser
{
    use CodeOfAnInterface;

    public function name(): int
    {
        return \random_int(0, 100);
    }
}
