<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

final class UnsafeCastFixFixtures80
{
    /**
     * @return list<int>
     */
    public function undefinedVariableIsHandedOn(bool $flag, bool $other, MagicGetPublicEntity $entity): array
    {
        if ($flag) {
            $row = $entity;
        }

        return [
            (int) $row?->next->views,
            (int) $row?->next->same()->views,
            (int) $row?->same()->views,
            (int) (match ($other) { true => $row, false => $entity })->views,
        ];
    }

    private MagicGetPublicEntity|false $current = false;

    public function find(bool $flag): MagicGetPublicEntity|false
    {
        return $flag ? new MagicGetPublicEntity() : false;
    }

    /**
     * @return list<int>
     */
    public function propertyOfSomethingElseThanAnObject(bool $flag, MagicGetPublicEntity|string $entityOrId): array
    {
        $entity = $this->find($flag);

        return [
            (int) $this->find($flag)->next->views,
            (int) $entity->next->views,
            (int) $this->current->next->views,
            (int) $this->find($flag)?->next->views,
            (int) $entityOrId->next->views,
        ];
    }
}
