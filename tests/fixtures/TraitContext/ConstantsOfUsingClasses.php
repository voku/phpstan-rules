<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Two constants must be the same in every using class.
 */
trait ConstantsOfUsingClasses
{
    // no error: true in one using class and false in the other
    public function differentConstants(): array
    {
        return [
            self::UNIT === 'Price (EUR)',
            self::MIME_TYPE === 'application/vnd.api+json',
            self::OPTIONS == null,
            self::FLAG == 1,
            self::OWNER === null ? 1 : 2,
            self::UNIT < 5,
            self::MIME_TYPE === 'application/vnd.api+yaml',
        ];
    }

    // no error: always true in one using class only
    public function onlyOneIsAlwaysTrue(): int
    {
        return $this->fooOrOther() === 'foo' ? 1 : 2;
    }

    // error: a constant list and a long text that are the same everywhere
    public function sameConstants(): array
    {
        return [
            self::NAMES == null,
            self::ACCEPT === 'application/vnd.api+json',
        ];
    }

    // error: a boolean is compared in every using class
    public function sameKindOfConstant(): bool
    {
        return self::IS_ACTIVE == 'yes';
    }

    // error: only one using class compares constants here, and the result is always false in both
    public function onlyOneConstant(): int
    {
        return $this->number() === 'foo' ? 1 : 2;
    }

    // error: PHPStan knows the result only in one using class
    public function onlyOneNativeFinding(): int
    {
        return $this->oneOf() == '7' ? 1 : 2;
    }

    // no error: the compared constants differ between the using classes
    public function arms(): int
    {
        switch (true) {
            case self::UNIT === 'Price (EUR)':
            case !(self::MIME_TYPE === 'application/vnd.api+yaml'):
                return 1;
            case self::UNIT === 'Price' || self::UNIT === 'Costs':
                return 2;
        }

        return 3;
    }

    // no error: the condition is always false, but the subject differs between the using classes
    public function subjects(): int
    {
        switch (self::IS_ACTIVE) {
            case $this->oneOf() === 'foo':
                return 1;
        }

        return 2;
    }

    // error in the last two lines: `'0' == 0` is true, but `'' === null` is as wrong as with any other string
    public function onlyOneConstantAgain(): array
    {
        return [
            $this->text() == 0,
            $this->emptyText() === null,
            $this->list() == null,
        ];
    }

    // error: PHPStan knows the number of values, but not the values
    public function noConstantArray(): bool
    {
        return $this->pair() == null;
    }

    // error: `false == ''` is true, but a boolean and a string do not fit in both
    public function onlyTheTypesDoNotFit(): bool
    {
        return $this->flag() == '';
    }
}

final class ConstantsOfInvoice
{
    use ConstantsOfUsingClasses;

    private const UNIT = 'Price (EUR)';

    private const MIME_TYPE = 'application/vnd.api+json';

    private const OPTIONS = [];

    private const FLAG = true;

    private const OWNER = null;

    private const NAMES = ['foo'];

    private const ACCEPT = 'application/vnd.api+xml';

    private const IS_ACTIVE = true;

    private function number(): int
    {
        return \random_int(0, 100);
    }

    /**
     * @return array{int}
     */
    private function pair(): array
    {
        return [\random_int(0, 100)];
    }

    /**
     * @return false
     */
    private function flag(): bool
    {
        return false;
    }

    /**
     * @return 'foo'
     */
    private function fooOrOther(): string
    {
        return 'foo';
    }

    private function text(): string
    {
        return \uniqid('', true);
    }

    private function emptyText(): string
    {
        return \uniqid('', true);
    }

    /**
     * @return array{'foo'}
     */
    private function list(): array
    {
        return ['foo'];
    }

    /**
     * @return 5|6
     */
    private function oneOf(): int
    {
        return \random_int(0, 1) === 1 ? 5 : 6;
    }
}

final class ConstantsOfOffer
{
    use ConstantsOfUsingClasses;

    private const UNIT = 'Weight';

    private const MIME_TYPE = 'application/vnd.api+xml';

    private const OPTIONS = ['foo'];

    private const FLAG = 2;

    private const OWNER = 'foo';

    private const NAMES = ['foo'];

    private const ACCEPT = 'application/vnd.api+xml';

    private const IS_ACTIVE = false;

    private function fooOrOther(): int
    {
        return \random_int(0, 100);
    }

    /**
     * @return array{string}
     */
    private function pair(): array
    {
        return [\uniqid('', true)];
    }

    private function flag(): bool
    {
        return \random_int(0, 1) === 1;
    }

    /**
     * @return '0'
     */
    private function text(): string
    {
        return '0';
    }

    /**
     * @return ''
     */
    private function emptyText(): string
    {
        return '';
    }

    /**
     * @return array<int, string>
     */
    private function list(): array
    {
        return \array_map('strval', \range(0, 1));
    }

    /**
     * @return 5
     */
    private function number(): int
    {
        return 5;
    }

    private function oneOf(): int
    {
        return \random_int(0, 100);
    }
}
