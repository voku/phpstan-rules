# VPR-17: Array shapes with only optional keys are not always non-empty

- **Ticket:** VPR-17
- **Lane:** VERIFY
- **Status:** open
- **Created:** 2026-12-24T12:01:22+00:00
- **Updated:** 2026-12-24T13:17:32+00:00
- **Summary:** Older gaps that the reviews of VPR-16 named; the first one is a wrong message and already in 3.10.0. (1) For a parameter of type array{a?: string}, if ($s == false) says 'Condition between array{a?: string} and false is always false, because only empty arrays are loosely equal to false', but [] == false is true in PHP. IfConditionHelper::getLooseEqualResultForConstantArray() treats a shape that may be empty as non-empty; the same for != true, == null and for arms of switch. (2) An arm that is itself a binary operator gets no array hint, e.g. switch ($items) { case $a == 'a': }, although case $flag does. (3) Names of classes and traits lose bytes that are not valid UTF-8 on the way from the workers of PHPStan, so two using classes with such names can be taken for one; very rare.
- **Next:** Plan (1); decide whether (2) and (3) are worth a change.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Moved by:** agent-loop
- **Moved from:** DOING
- **Archive disposition:** completed

## Agent Task Brief
Test first. Start with a fixture that shows the messages for array{a?: string} compared with false, true and null, with if, != and switch.
