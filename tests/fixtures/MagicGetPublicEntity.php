<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * The same property as in the parent, but readable from outside.
 */
class MagicGetPublicEntity extends MagicGetEntity
{
    public int $views = 0;

    public self $next;

    public ?self $optional = null;

    public function same(): self
    {
        return $this;
    }
}
