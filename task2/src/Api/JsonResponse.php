<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Thrown by DatasetController to carry a JSON response payload.
 * The entry point (api.php) catches this, sets the HTTP status, and echoes the body.
 * Using an exception instead of exit() keeps the controller fully unit-testable.
 */
final class JsonResponse extends \RuntimeException
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public readonly array $data,
        public readonly int $status = 200,
    ) {}
}
