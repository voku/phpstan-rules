<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Only ArmsOfAnInterfaceGallery is \Countable, and no using class is an \Iterator.
 */
trait ArmsOfAnInterface
{
    // no error: every using class compares number(), and only one of them returns an object
    public function otherOperandOfTheArm(): int
    {
        return match (true) {
            ($this instanceof \Countable && $this->isBig()) || $this->number() == 5 => 1,
            default => 2,
        };
    }

    // error: every using class compares date()
    public function firstOperandOfTheArm(): int
    {
        return match (true) {
            $this->date() == 5 && $this instanceof \Iterator && $this->isBig() => 1,
            default => 2,
        };
    }

    // error: a gallery takes the first arm, so only the page gets to the second one
    public function armAfterTheInterface(): int
    {
        return match (true) {
            $this instanceof \Countable => 1,
            $this->year() => 2,
            default => 3,
        };
    }

    // error: like above
    public function caseAfterTheInterface(): int
    {
        switch (true) {
            case $this instanceof \Countable:
                return 1;
            case $this->year():
                return 2;
        }

        return 3;
    }

    private function date(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }

    private function isBig(): bool
    {
        return \random_int(0, 1) === 1;
    }
}

final class ArmsOfAnInterfaceGallery implements \Countable
{
    use ArmsOfAnInterface;

    public function count(): int
    {
        return 1;
    }

    private function number(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }

    private function year(): bool
    {
        return \random_int(0, 1) === 1;
    }
}

final class ArmsOfAnInterfacePage
{
    use ArmsOfAnInterface;

    private function number(): int
    {
        return \random_int(0, 100);
    }

    /**
     * @return 2026
     */
    private function year(): int
    {
        return 2026;
    }
}
