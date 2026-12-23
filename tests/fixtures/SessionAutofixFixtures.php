<?php

declare(strict_types=1);

namespace voku\PHPStan\Rules\Test\fixtures;

/**
 * PHPStan types both variables as an array, but `$_SESSION` is undefined without an active session, and
 * `$http_response_header` if the connection failed.
 */
final class SessionAutofixFixtures
{
    public function hasSessionData(): bool
    {
        if ($_SESSION) {
            return true;
        }

        return false;
    }

    public function hasResponse(string $url): bool
    {
        @file_get_contents($url);
        if ($http_response_header) {
            return true;
        }

        return false;
    }
}
