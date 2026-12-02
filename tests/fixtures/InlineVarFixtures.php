<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\Fixtures\InlineVar;

/**
 * @return array<string, int>
 */
function load(): array
{
    return [];
}

function singleStarCast(): int
{
    /* @var array<string,int> $data */
    $data = load();

    /* @phpstan-var array<string,int> $other */
    $other = load();

    /** @var array<string, int> $fine */
    $fine = load();

    /* @var array<string, int> $spaced */
    $spaced = load();

    /* the @var tag in prose without a variable stays silent */
    $prose = load();

    return \count($data) + \count($other) + \count($fine) + \count($prose) + \count($spaced);
}
