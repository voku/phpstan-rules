<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

trait UsingClassTrait
{
    // the same text for every using class, although it names one of them
    public function namesOneUsingClass(UsingClassUser $user): bool
    {
        return $user == 5;
    }

    // the texts differ only in the name of the using class
    public function namesItself(): bool
    {
        return $this == 5;
    }

    // true in one using class and false in the other
    public function differentConstant(): bool
    {
        return self::TYPE === 1;
    }

    public function sameConstant(): bool
    {
        return self::VERSION === 1;
    }

    // only UsingClassGroup can get here
    public function unreachable(): bool
    {
        if ($this instanceof \Countable) {
            return !$this->members();
        }

        return false;
    }

    // PHPStan reports this too
    public function sameConstantLoose(): bool
    {
        return self::VERSION == 1;
    }
}
