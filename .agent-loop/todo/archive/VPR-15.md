# VPR-15: Do not report ??= as a comparison

- **Ticket:** VPR-15
- **Lane:** READY
- **Status:** open
- **Created:** 2026-12-23T20:05:25+00:00
- **Updated:** 2026-12-23T21:35:10+00:00
- **Summary:** $logger ??= new Logger() is reported as 'Coalesce: Do not compare objects directly', and $type ??= 'string' as 'string in combination with non-string'. ??= works like ??, which has been skipped since VPR-7, and compares nothing. In ten public packages (e.g. CakePHP, Laravel, Symfony) 169 of 1915 findings are wrong because of this. Found while preparing VPR-12.
- **Next:** Skip the type comparison checks for AssignOp\Coalesce as for BinaryOp\Coalesce.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Archive disposition:** completed

## Agent Task Brief
Test first. Assignment and Yoda checks inside the right side must stay.
