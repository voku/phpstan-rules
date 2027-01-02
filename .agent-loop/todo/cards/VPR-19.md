# VPR-19: Decide on the two open points of VPR-18

- **Ticket:** VPR-19
- **Lane:** BACKLOG
- **Created:** 2027-01-02T11:47:15+00:00
- **Updated:** 2027-01-02T11:47:15+00:00
- **Summary:** Points that VPR-17 and VPR-18 left open. (1) An arm that is itself a binary operator gets no array hint, e.g. switch ($items) { case $a == 'a': }, although case $flag does. (2) Names of classes and traits lose bytes that are not valid UTF-8 on the way from the workers of PHPStan, so two using classes with such names can be taken for one; very rare.
- **Next:** Decide whether either is worth a change; drop the card if not.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
