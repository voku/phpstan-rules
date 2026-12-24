<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures\TraitContext;

/**
 * Every using class has the finding, but not for the same reason.
 */
trait DifferentReasons
{
    // error: always false, in the draft because of the left operand, in the archive because of the right one
    public function anotherOperandDecides(): bool
    {
        return $this->isPublic() && $this->hasChanges();
    }

    // error: the same for a condition that needs both parts to be false
    public function anotherOperandDecidesInBothParts(): bool
    {
        return $this->isReady() && (
            ($this->isPublic() && $this->hasChanges()) || ($this->hasChanges() && $this->isPublic())
        );
    }

    // no error for the condition: always false in the draft because of the type, and another using class can have another one
    public function onlyAConstantDecides(): bool
    {
        return self::TYPE === 'archive' && $this->hasChanges();
    }

    // error: a string in the draft and an array in the archive, and neither fits a number
    public function anotherType(): bool
    {
        return $this->content() > 5;
    }

    // error: no operand of the arm decides anything, but the arm is compared with an object
    public function armWithTwoOperands(\DateTimeImmutable $date, bool $isNew): int
    {
        switch ($date) {
            case !($this->isReady() && $isNew):
                return 1;
        }

        return 2;
    }

    // error: the constants are the same in both using classes
    public function manyConstants(): bool
    {
        return $this->isReady() && (
            (self::MODE === 'a0' && self::MODE === 'b0' && self::DRIVER === 'c0')
            || (self::MODE === 'a1' && self::MODE === 'b1' && self::DRIVER === 'c1')
            || (self::MODE === 'a2' && self::MODE === 'b2' && self::DRIVER === 'c2')
            || (self::MODE === 'a3' && self::MODE === 'b3' && self::DRIVER === 'c3')
            || (self::MODE === 'a4' && self::MODE === 'b4' && self::DRIVER === 'c4')
            || (self::MODE === 'a5' && self::MODE === 'b5' && self::DRIVER === 'c5')
            || (self::MODE === 'a6' && self::MODE === 'b6' && self::DRIVER === 'c6')
            || (self::MODE === 'a7' && self::MODE === 'b7' && self::DRIVER === 'c7')
            || (self::MODE === 'a8' && self::MODE === 'b8' && self::DRIVER === 'c8')
            || (self::MODE === 'a9' && self::MODE === 'b9' && self::DRIVER === 'c9')
            || (self::MODE === 'a10' && self::MODE === 'b10' && self::DRIVER === 'c10')
            || (self::MODE === 'a11' && self::MODE === 'b11' && self::DRIVER === 'c11')
        );
    }

    private function isReady(): bool
    {
        return \random_int(0, 1) === 1;
    }
}

final class DifferentReasonsOfDraft
{
    use DifferentReasons;

    private const TYPE = 'draft';

    private const MODE = 'rw';

    private const DRIVER = 'pdo';

    /**
     * @return false
     */
    private function isPublic(): bool
    {
        return false;
    }

    private function hasChanges(): bool
    {
        return \random_int(0, 1) === 1;
    }

    private function content(): string
    {
        return \uniqid('', true);
    }
}

final class DifferentReasonsOfArchive
{
    use DifferentReasons;

    private const TYPE = 'archive';

    private const MODE = 'rw';

    private const DRIVER = 'pdo';

    private function isPublic(): bool
    {
        return \random_int(0, 1) === 1;
    }

    /**
     * @return false
     */
    private function hasChanges(): bool
    {
        return false;
    }

    /**
     * @return array<int, int>
     */
    private function content(): array
    {
        return [\random_int(0, 1)];
    }
}
