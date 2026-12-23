<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class LossyFloatToIntConstants
{
    private const LIMIT = 1e6;

    /**
     * @param 1.0|2.0 $whole
     * @param 1.0|2.5 $mixed
     * @param 1.0|null $maybe
     *
     * @return list<int>
     */
    public function constants(float $whole, float $mixed, ?float $maybe): array
    {
        return [
            (int) 1e6,
            intval(1e3),
            (int) -2.0,
            (int) self::LIMIT,
            (int) $whole,
            (int) $maybe,
            (int) -9223372036854775808.0,
            (int) 2.5, // ERROR
            (int) $mixed, // ERROR
            (int) 1e30, // ERROR
            (int) -1e30, // ERROR
            (int) 9223372036854775807.0, // ERROR: rounded up to 2 ** 63, which does not fit
            (int) \INF, // ERROR
            (int) \NAN, // ERROR
        ];
    }
}
