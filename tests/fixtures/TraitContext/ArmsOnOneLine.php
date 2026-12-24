<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

trait ArmsOnOneLine
{
    // error only for third(): each of the other arms is wrong in one using class only
    public function arms(): int
    {
        return match (true) { $this->first() == 1, $this->second() == 2, $this->third() == 3 => 1, default => 2 };
    }

    // the same for switch
    public function cases(): int
    {
        switch (true) { case $this->first() == 1: case $this->second() == 2: case $this->third() == 3: return 1; }

        return 2;
    }

    // no error: each line is wrong in one using class only
    public function oneCaseOnTwoLines(): int
    {
        switch (true) {
            case $this->first() == 1
                || $this->second() == 2:
                return 1;
        }

        return 2;
    }
}

final class ArmsOnOneLineUserA
{
    use ArmsOnOneLine;

    public function first(): \stdClass
    {
        return new \stdClass();
    }

    public function second(): int
    {
        return \random_int(0, 100);
    }

    public function third(): \stdClass
    {
        return new \stdClass();
    }
}

final class ArmsOnOneLineUserB
{
    use ArmsOnOneLine;

    public function first(): int
    {
        return \random_int(0, 100);
    }

    public function second(): \stdClass
    {
        return new \stdClass();
    }

    public function third(): \stdClass
    {
        return new \stdClass();
    }
}
