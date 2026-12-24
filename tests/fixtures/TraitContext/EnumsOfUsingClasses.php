<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * An enum case is a constant like any other one.
 */
trait EnumsOfUsingClasses
{
    // no error: another using class could be active
    public function differentCases(): bool
    {
        return self::STATUS == EnumsOfUsingClassesStatus::Active;
    }

    // error: the same case in every using class
    public function sameCases(): bool
    {
        return self::DEFAULT_STATUS == EnumsOfUsingClassesStatus::Active;
    }

    // error: an enum is never equal to a number
    public function caseAndNumber(): bool
    {
        return self::STATUS == 1;
    }

    // no error: `match` compares two enums, although only `??` tells which one
    public function caseOrDefault(?EnumsOfUsingClassesStatus $status): int
    {
        return match (self::DEFAULT_STATUS) {
            $status ?? EnumsOfUsingClassesStatus::Active => 1,
            default => 2,
        };
    }
}

enum EnumsOfUsingClassesStatus
{
    case Active;
    case Inactive;
    case Archived;
}

final class EnumsOfInvoice
{
    use EnumsOfUsingClasses;

    private const STATUS = EnumsOfUsingClassesStatus::Inactive;

    private const DEFAULT_STATUS = EnumsOfUsingClassesStatus::Inactive;
}

final class EnumsOfOffer
{
    use EnumsOfUsingClasses;

    private const STATUS = EnumsOfUsingClassesStatus::Archived;

    private const DEFAULT_STATUS = EnumsOfUsingClassesStatus::Inactive;
}
