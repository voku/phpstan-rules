<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * An operand can check the constant that the next one compares. The invoice has no channel and no owner.
 */
trait GuardedConstants
{
    // no error: always false in both using classes, but another one can have the channel "mail"
    public function guardInFront(): array
    {
        return [
            self::CHANNEL !== null && self::CHANNEL === 'mail',
            null !== self::CHANNEL && 'mail' === self::CHANNEL,
            self::CHANNEL === null || self::CHANNEL !== 'mail',
            $this->isReady() && self::CHANNEL !== null && self::CHANNEL === 'mail',
            $this->isReady() && (self::CHANNEL !== null and self::CHANNEL === 'mail'),
            $this->isReady() && (self::CHANNEL === 'mail' or self::CHANNEL === 'post'),
            $this->owner !== null && $this->owner === 5,
            self::CHANNEL !== null && self::CHANNEL === 'mail' ? 1 : 2,
        ];
    }

    // no error: the same with the check around it
    public function guardAroundIt(): bool
    {
        if (self::CHANNEL !== null) {
            return $this->isReady() && self::CHANNEL === 'mail';
        }

        return false;
    }

    // error: always false because of isVerbose(), too
    public function anotherOperandDecides(): array
    {
        return [
            self::CHANNEL !== null && $this->isVerbose(),
            $this->isReady() && (self::CHANNEL !== null and $this->isVerbose()),
            $this->isReady() && !(self::CHANNEL === null or !$this->isVerbose()),
        ];
    }

    /**
     * @return false
     */
    private function isVerbose(): bool
    {
        return false;
    }

    private function isReady(): bool
    {
        return \random_int(0, 1) === 1;
    }
}

final class GuardedConstantsOfInvoice
{
    use GuardedConstants;

    private const CHANNEL = null;

    /**
     * @var null
     */
    private $owner;
}

final class GuardedConstantsOfOffer
{
    use GuardedConstants;

    private const CHANNEL = 'db';

    /**
     * @var 7
     */
    private $owner = 7;
}
