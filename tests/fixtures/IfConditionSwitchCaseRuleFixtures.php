<?php

namespace voku\PHPStan\Rules\Test\fixtures;

// double negative integer conditions
$a = rand(0, 1);
switch ($a) {
    case 1:
        // ...
        break;
}

// Non-empty string is never empty
$a = 'test';
switch ($a) {
    case '':
        // ...
        break;
    default:
        // ...
        break;
}

// Do not compare objects directly v1
$a = new \stdClass();
switch (true) {
    case $a != '':
        // ...
        break;
}

// Do not compare boolean and int
$a = rand(0, 1) ? true : false;
switch ($a) {
    case 1:
        // ...
        break;
}

// Do not compare boolean and string
$a = rand(0, 1) ? true : false;
switch ($a) {
    case '':
        // ...
        break;
    default:
        // ...
        break;
}

// Non-empty string is always empty
$a = 'test';
switch ($a) {
    case '':
        // ...
        break;
    default:
        // ...
        break;
}

// Use a method to check the condition e.g. `$foo->value()` instead of `$foo`.
$a = new \stdClass();
$b = rand(0, 1) ? true : false;
switch (true) {
    case $a && !$b:
        // ...
        break;
}

// Do not compare objects directly v2
switch (true) {
    case '2032-03-04' <= new \DateTimeImmutable():
        // ...
        break;
    case '2032-03-04' >= new \DateTimeImmutable():
        // ...
        break;
    case '2032-03-04' == new \DateTimeImmutable():
        // ...
        break;
}

class A1Switch
{
    public function foo(self $bar)
    {
        // Allow this and static comparison
        switch (true) {
            case $bar === $this:
                //
                break;
        }
    }
}

// Intercept binary op wherever they are
$var = function(): bool {
    return '2032-03-04' <= new \DateTimeImmutable();
};

// Allow NULL checks on objects
$a = [new \DateTime(), new \DateTime()];
$rand = random_int(0, 5);
$b = isset($a[$rand]) ? $a[$rand] : null;
$b = $a[$rand] ?? null;

if ($date instanceof \DateTimeImmutable || $date === null) {
    // Do not compare nullable objects on non-strict binary operators
    switch (true) {
        case $date < '2013-04-05':
            //
            break;
    }

    // Allow strict comparison
    switch (true) {
        case $date === null:
            //
            break;
    }

    // Do not compare nullable DateTime
    switch (true) {
        case $date < new \DateTimeImmutable():
            //
            break;
    }

    if ($date !== null) {
        // Allow DateTime comparison when type is certain
        switch (true) {
            case $date < new \DateTimeImmutable():
                //
                break;
        }
    }
}

// Allow AND && OR checks on objects
$a = random_int(0, 1) ? new \SplFixedArray(2) : null;
$b = random_int(0, 1) ? new \SplFixedArray(2) : null;
$c = 1;

switch (true) {
    case (bool)$b:
        // ...
        break;
}

switch (true) {
    case !$b:
        // ...
        break;
}

switch (true) {
    case !$b && $c:
        // ...
        break;
}

switch (true) {
    case $c && !$b:
        // ...
        break;
}

switch (true) {
    case !$c && $b:
        // ...
        break;
}

switch (true) {
    case $a !== null:
        // ...
        break;
}

switch (true) {
    case $b && $a !== null:
        // ...
        break;
}

// do not report this
$postTmp = $_POST ?? [];
$getTmp = $_GET ?? [];
switch (true) {
    case isset($_REQUEST) && ($getTmp + $postTmp) != $_REQUEST:
        // ...
        break;
}

/** @var numeric $a */
$a = '1';
switch (true) {
    case (bool)$a && '0':
        // ...
        break;
}

switch (true) {
    case (bool)$a && '':
        // ...
        break;
}

switch (true) {
    case (bool)$a && false:
        // ...
        break;
}

// check for "__toString()" usage
function doStuff(): string {
    $id = new MyId('donut');

    return 'My favorite identifier is ' . $id;
}

/**
 * @param int $permission
 *
 * @phpstan-param FooConst::USER_PERMISSION_* $permission
 */
function hasPermissionsSwitch($permission): bool
{
    switch ($permission) {
        case FooConst::USER_PERMISSION_NONE:
            return false;
        default:
            return true;
    }
}

// check assignment in condition
switch (true) {
    case 1 === 1 && $b = rand(0, 1):
        // ...
        break;
}

while (1 === 1 && $a = rand(0, 1)) {
    // ...
}

// check yoda - ok
$foo = 'generated';
switch (true) {
    case !is_dir("/tmp/" . $foo) && !mkdir("/tmp/" . $foo) && !is_dir("/tmp/" . $foo):
        // ...
        break;
}

// check yoda - error
$i = 5;
switch (true) {
    case 4 > $i:
        // ...
        break;
}

switch (true) {
    case rand(0, 10) > 5:
        $storage_id = "NULL";
        break;
    default:
        $storage_id = rand(0, 10) > 5 ? rand() : null;
        break;
}

switch ($storage_id) {
    case "NULL":
        // ...
        break;
}

/** @var array<array-key,mixed> $customer */
$customer = [];
switch (true) {
    case $customer == false:
        // ...
        break;
}

/** @var array<array-key,mixed> $customer */
$customer = [];
switch ($customer) {
    case true:
        // ...
        break;
    default:
        // ...
        break;
}

/** @var array<array-key,mixed> $customer */
$customer = [];
switch (true) {
    case $customer == false:
        // ...
        break;
}

/** @phpstan-var non-empty-list<1> $customer */
$customer = [1, 1, 1];
switch (true) {
    case $customer == false:
        // ...
        break;
}

// Error: nested boolean-style switch case still needs object method usage checks
$obj = new \stdClass();
$flag = rand(0, 1) ? true : false;
switch (true) {
    case $obj && $flag:
        // ...
        break;
}

// OK: integer switch is fine
$val = rand(0, 3);
switch ($val) {
    case 1:
        // ...
        break;
    case 2:
        // ...
        break;
    default:
        // ...
        break;
}

// OK: string switch is fine
$color = rand(0, 1) ? 'red' : 'blue';
switch ($color) {
    case 'red':
        // ...
        break;
    default:
        // ...
        break;
}

// OK: processBooleanComparison only checks ConstantIntegerType and ConstantStringType,
// not float — bool vs float does not trigger an error
$boolVal = rand(0, 1) ? true : false;
switch ($boolVal) {
    case 1.5:
        // ...
        break;
}

// OK: processBooleanComparison only checks ConstantIntegerType and ConstantStringType,
// not null — bool vs null does not trigger an error
$boolVal2 = rand(0, 1) ? true : false;
switch ($boolVal2) {
    case null:
        // ...
        break;
}

// Error: `and` is a logical operator like `&&`, the object needs the same method usage check
switch (true) {
    case ($obj and $flag):
        // ...
        break;
}

/**
 * Only `$items == $boolOrNull` checks the truth value of an array subject.
 *
 * @param array<int, string>           $items
 * @param non-empty-array<int, string> $nonEmpty
 */
function switchArraySubject(array $items, array $nonEmpty, bool $flag, ?bool $maybe, string $name, ?string $label): int
{
    // OK
    switch ($items) {
        case []:
            return 1;
        case ['foo']:
            return 2;
        case $name:
            return 9;
        case $label:
            return 10;
        default:
            break;
    }

    // OK
    switch ($nonEmpty) {
        case ['foo']:
            return 3;
        default:
            break;
    }

    // Error
    switch ($items) {
        case $flag:
            return 4;
    }

    // Error
    switch ($items) {
        case null:
            return 5;
    }

    // Error
    switch ($items) {
        case $maybe:
            return 6;
    }

    // Error
    switch ($nonEmpty) {
        case false:
            return 7;
    }

    return 8;
}

/**
 * `$subject == $arm` compares the value of the arm, whatever operator the arm contains.
 *
 * @param array<int, string> $items
 * @param false|null         $empty
 */
function switchOperatorInAnArm(array $items, $empty, bool $flag, string $name, ?string $label, \DateTimeImmutable $date, \stdClass $object): int
{
    // Error: the arm is negated, not the array
    switch ($items) {
        case !$flag:
            return 1;
    }

    // Error
    switch ($items) {
        case $empty:
            return 2;
    }

    // OK: the arm is a comparison of its own
    switch (false) {
        case $name != 'a':
            return 3;
    }

    // Error, but not because of a double negation
    switch (0) {
        case $name != 'a':
            return 4;
    }

    // Error: always false
    switch (['foo']) {
        case 1 != 1:
            return 5;
    }

    // Error: the arm is `$label` or 'x'
    switch ($date) {
        case $label ?? 'x':
            return 6;
    }

    // Error: the object has a method for this
    switch ($object) {
        case $label ?? 'x':
            return 7;
    }

    // Error: always true
    switch ([]) {
        case 1 != 1:
            return 8;
    }

    return 9;
}

/**
 * @param array{a?: string} $optional
 */
function switchWithAShapeThatMayBeEmpty(array $optional): int
{
    // OK: `[] == false`
    switch ($optional) {
        case 1 != 1:
            return 1;
    }

    return 2;
}
