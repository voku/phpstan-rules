<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

interface HasAnyViews
{
    public int|string $views { get; }
}
