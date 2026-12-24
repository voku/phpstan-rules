<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * The text about a truth value depends on the type, but it is the same mistake in every using class.
 */
trait TruthValuesOfUsingClasses
{
    // error
    public function booleanAndOther(): bool
    {
        return $this->isActive() === self::YES;
    }

    // error
    public function negatedBooleanAndOther(): int
    {
        return !($this->isActive() === self::YES) ? 1 : 2;
    }

    // error
    public function truthOfAnArray(): int
    {
        $options = $this->options();
        if ($options) {
            return 1;
        }

        return 2;
    }

    private function isActive(): bool
    {
        return \random_int(0, 1) === 1;
    }
}

final class TruthValuesOfInvoice
{
    use TruthValuesOfUsingClasses;

    private const YES = 1;

    /**
     * @return array{host: string}
     */
    private function options(): array
    {
        return ['host' => 'localhost'];
    }
}

final class TruthValuesOfOffer
{
    use TruthValuesOfUsingClasses;

    private const YES = 'yes';

    /**
     * @return array<string, string>
     */
    private function options(): array
    {
        return \array_filter(['host' => \uniqid('', true)]);
    }
}
