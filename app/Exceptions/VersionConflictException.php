<?php

namespace App\Exceptions;

use RuntimeException;

class VersionConflictException extends RuntimeException
{
    public function __construct(
        public readonly int $expectedVersion,
        public readonly int $currentVersion,
        public readonly string $currentStatus,
    ) {
        $statusLabel = ucfirst($currentStatus);
        parent::__construct(
            "Request changed (expected v{$expectedVersion}, current v{$currentVersion}, status {$statusLabel}). Reload and try again."
        );
    }
}
