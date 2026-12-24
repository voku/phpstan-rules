<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Only CodeOfAnInterfaceInMatchGroup is \Countable.
 */
trait CodeOfAnInterfaceInMatch
{
    private int $count = 0;

    // error in the first and third arm: every using class gets to the second one, and only one of them returns an object
    public function arms(): int
    {
        return match (true) {
            $this instanceof \Countable
                && $this->owner() == 'foo' => 1,
            $this->name() == 5 => 2,
            !($this->count === 0 || ($this instanceof \Countable && $this->owner() == 'foo')) => 3,
            default => 4,
        };
    }

    // error in both cases: the first one is true for every other class, so only the group gets to the second one
    public function cases(): int
    {
        switch (true) {
            case !$this instanceof \Countable
                || $this->owner() == 'foo':
                return 1;
            case $this->name() == 5:
                return 2;
        }

        return 3;
    }
}

final class CodeOfAnInterfaceInMatchGroup implements \Countable
{
    use CodeOfAnInterfaceInMatch;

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

final class CodeOfAnInterfaceInMatchUser
{
    use CodeOfAnInterfaceInMatch;

    public function name(): int
    {
        return \random_int(0, 100);
    }
}
