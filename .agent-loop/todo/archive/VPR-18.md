# VPR-18: No test compares array shapes without PHPStan's bleeding edge

- **Ticket:** VPR-18
- **Lane:** VERIFY
- **Status:** open
- **Created:** 2026-12-24T13:17:30+00:00
- **Updated:** 2027-01-02T10:59:43+00:00
- **Summary:** Points that VPR-17 left open. (1) PHPStan's RuleTestCase runs with bleeding edge, a normal analysis does not. accepts() gives different results for array shapes in the two: array{} accepts non-empty-array{a?: string, b?: int} on 2.4.1 without bleeding edge and on 2.1.56 in both modes. So the unit tests on 2.4.1 cannot see it if the accepts() check in IfConditionHelper::getLooseEqualResultForConstantArray() moves in front of the array check, and nobody would notice other differences of this kind. The comment there names only the case without bleeding edge. (2) An arm that is itself a binary operator gets no array hint, e.g. switch ($items) { case $a == 'a': }, although case $flag does. (3) Names of classes and traits lose bytes that are not valid UTF-8 on the way from the workers of PHPStan, so two using classes with such names can be taken for one; very rare.
- **Next:** Plan (1); decide whether (2) and (3) are worth a change.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Moved by:** agent-loop
- **Moved from:** DOING
- **Archive disposition:** completed
- **Archived by:** standing:agent-loop

## Agent Task Brief
Test first. Run the fixtures of the rules once through the real phpstan command without bleeding edge and compare the findings with the ones of the unit tests; look at each difference before you decide on a permanent test.
