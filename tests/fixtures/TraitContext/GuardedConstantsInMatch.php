<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

trait GuardedConstantsInMatch
{
    // no error: always false in both using classes, but another one can have the channel "mail"
    public function guardInAnArm(): int
    {
        return match (true) {
            self::CHANNEL !== null && self::CHANNEL === 'mail' => 1,
            default => 2,
        };
    }

    // no error: the same if the arm before checks the constant
    public function guardInTheArmBefore(): int
    {
        return match (true) {
            self::CHANNEL === null => 1,
            self::CHANNEL == 5 => 2,
            default => 3,
        };
    }
}

final class GuardedConstantsInMatchOfInvoice
{
    use GuardedConstantsInMatch;

    private const CHANNEL = null;
}

final class GuardedConstantsInMatchOfOffer
{
    use GuardedConstantsInMatch;

    private const CHANNEL = 'db';
}
