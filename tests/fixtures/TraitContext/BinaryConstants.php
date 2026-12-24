<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

trait BinaryConstants
{
    // no error: the constants are different bytes, and neither of them is valid UTF-8
    public function hasTheLetter(): bool
    {
        return self::LETTER === "\xE9";
    }

    // error: the same byte in both using classes
    public function hasTheSeparator(): bool
    {
        return self::SEPARATOR === "\xFF";
    }
}

final class BinaryConstantsOfInvoice
{
    use BinaryConstants;

    private const LETTER = "\xE9";

    private const SEPARATOR = "\xFE";
}

final class BinaryConstantsOfOffer
{
    use BinaryConstants;

    private const LETTER = "\xE8";

    private const SEPARATOR = "\xFE";
}
