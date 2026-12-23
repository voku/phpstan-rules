<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

class RedundantMixedVarFixtures
{
    public mixed $payload = null;

    /**
     * @var mixed
     */
    public $untyped = null;

    public static mixed $shared = null;

    public function nativeMixed(): mixed
    {
        /** @var mixed $payload */
        $payload = $this->payload;

        return $payload;
    }

    public function phpDocMixed(): mixed
    {
        /** @var mixed $untyped */
        $untyped = $this->untyped;

        return $untyped;
    }

    public function nativeStaticMixed(): mixed
    {
        /** @var mixed $shared */
        $shared = self::$shared;

        return $shared;
    }

    public function nativeMixedOfAnotherObject(self $other): mixed
    {
        /** @var mixed $payload */
        $payload = $other->payload;

        return $payload;
    }

    /**
     * @param self $other
     */
    public function nativeMixedOfAPhpDocReceiver($other): mixed
    {
        /** @var mixed $payload */
        $payload = $other->payload;

        return $payload;
    }

    public function nativeTypeOfAnIntersection(MagicGetPublicEntity $entity): int
    {
        if ($entity instanceof \Countable) {
            /** @var int $views */
            $views = $entity->views;

            return $views;
        }

        return 0;
    }

    /**
     * @param RedundantMixedVarChildFixtures $other
     */
    public function propertyOnlyOfThePhpDocClass(self $other): mixed
    {
        /** @var mixed $extra */
        $extra = $other->extra;

        return $extra;
    }
}
