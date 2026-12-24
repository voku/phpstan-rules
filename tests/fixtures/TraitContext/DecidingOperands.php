<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Only the channel differs between the using classes. It does not matter if the other operand decides.
 */
trait DecidingOperands
{
    // error: always false because of isVerbose()
    public function rightOperandDecides(): bool
    {
        return self::CHANNEL === 'db' && $this->isVerbose();
    }

    // error: always false because of isVerbose()
    public function leftOperandDecides(): int
    {
        return !($this->isVerbose() && self::CHANNEL === 'db') ? 1 : 2;
    }

    // no error for the condition: always false because of the channel, and another using class can have another one
    public function channelDecides(): array
    {
        return [
            self::CHANNEL === 'mail' && $this->isReady(),
            $this->isReady() && (self::DRIVER === 'pdo' || self::CHANNEL === 'mail'),
            $this->isReady() && !(self::DRIVER !== 'pdo' && self::CHANNEL !== 'mail'),
        ];
    }

    // error: the date is an object in every using class
    public function dateInAnArm(): int
    {
        switch (true) {
            case self::CHANNEL !== 'mail' && $this->date() == '2020-01-01':
                return 1;
        }

        return 2;
    }

    // error: a number is never 1 and 2, but only in the offer the right operand alone tells this
    public function bothOperandsDecide(): bool
    {
        $number = $this->number();

        return $number === 1 && $number === 2;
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

    private function date(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}

final class DecidingOperandsOfInvoice
{
    use DecidingOperands;

    private const DRIVER = 'dbal';

    private const CHANNEL = 'db';

    private function number(): int
    {
        return \random_int(0, 100);
    }
}

final class DecidingOperandsOfOffer
{
    use DecidingOperands;

    private const DRIVER = 'dbal';

    private const CHANNEL = 'file';

    /**
     * @return 1
     */
    private function number(): int
    {
        return 1;
    }
}
