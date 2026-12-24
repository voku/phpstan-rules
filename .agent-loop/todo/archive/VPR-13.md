# VPR-13: Do not report 'Non-empty array is never empty.' for every arm of a match with an array subject

- **Ticket:** VPR-13
- **Lane:** READY
- **Status:** open
- **Created:** 2026-12-23T01:10:35+00:00
- **Updated:** 2026-12-23T21:19:44+00:00
- **Summary:** match ($array) { ... } with a non-empty array as subject reports the message once per arm, although the subject is compared by identity and not used as a truth value. Existed before VPR-10.
- **Next:** Pin the current output in a fixture, then skip the truthiness check for a subject that is compared with an arm.
- **Validation:** php vendor/bin/phpunit -c phpunit.xml; php vendor/bin/phpstan analyse
- **Format version:** 1
- **Archive disposition:** completed

## Agent Task Brief
Find where IfConditionMatchRule passes the subject to the array check of IfConditionHelper and keep only findings about the comparison itself. match (true) and match (false) must keep their findings.
