<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * @param int|float    $number
 * @param float|string $numeric
 *
 * @return list<int>
 */
function lossyFloatToInt(float $price, ?float $maybe, int $count, $number, $numeric, string $text): array
{
    return [
        (int) $price, // ERROR
        intval($price), // ERROR
        \intval($maybe), // ERROR
        (int) ($price * 100), // ERROR
        (int) round($price),
        (int) floor($price),
        intval(ceil($price)),
        (int) $count,
        (int) $number,
        (int) $numeric,
        (int) $text,
        intval($text, 16),
    ];
}
