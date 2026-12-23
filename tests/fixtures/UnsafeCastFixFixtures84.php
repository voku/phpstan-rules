<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class UnsafeCastFixFixtures84
{
    /**
     * @param HasIntegerViews $entity
     */
    public function narrowerPropertyOnlyByPhpDoc(HasAnyViews $entity): int
    {
        return (int) $entity->views;
    }

    public function nativelyNarrowProperty(HasIntegerViews $entity): int
    {
        return (int) $entity->views;
    }
}
