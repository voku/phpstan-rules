# VPR-16: Correct the hints for unusual switch and match arms

- **Ticket:** VPR-16
- **Lane:** VERIFY
- **Status:** open
- **Created:** 2026-12-23T21:34:54+00:00
- **Updated:** 2026-12-24T12:01:24+00:00
- **Summary:** Older gaps that the reviews of VPR-13 named and that VPR-13 left alone. (1) switch ($items) with case null or case false recommends count($foo) > 0, although these arms match an empty array. (2) switch ($items) with case !$flag says 'instead of `!$foo`', although the arm is negated and not the array. (3) match (false) and switch (false) with a != arm say 'double negative boolean conditions'. (4) An array arm of switch (true) is not reported, but the same arm of match (true) is. (5) match (['foo']) with an arm like 1 == 1 still says that non-empty arrays are loosely equal to true, although match compares by identity. (6) An arm like case $a ?? 'x' or $a ?? 'x' => is not compared with an object subject, although an arm with ??= is; the reviews of VPR-15 named it. (7) The cast fix of VPR-14 has no fixture line for a possibly undefined variable in a nested branch, e.g. ($row === $other ? ($n > 1 ? $entity : $row) : $entity)->views; the code is right, but a later change could break it without a failing test. (8) Rare trait cases that the reviews of VPR-12 named: a compared constant is still reported although it differs if the comparison is hidden in an array or in a ternary that is itself an operand (self::C !== null && [self::C] === ['mail']), or if no using class can enter the block around it; two constants that differ only in bytes that are not valid UTF-8 look the same, because the workers of PHPStan drop such bytes.
- **Next:** Decide which of these are worth a change; the code is unusual.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Moved by:** agent-loop
- **Moved from:** DOING
- **Archive disposition:** completed

## Agent Task Brief
Test first. Start with a fixture that shows the five messages as they are today.
