<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Normalizes a client-supplied display path. The result is metadata only and is
 * never used to build a server storage path, but it is still validated so that
 * traversal sequences never reach the rest of the system.
 */
final class RelativePath
{
    /**
     * @throws InvalidArgumentException when the path attempts traversal.
     */
    public static function normalize(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));

        // Collapse repeated slashes and ensure a single leading slash.
        $path = '/'.ltrim(preg_replace('#/+#', '/', $path) ?? '', '/');

        $segments = array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== '');

        foreach ($segments as $segment) {
            if ($segment === '..' || $segment === '.') {
                throw new InvalidArgumentException('The relative path may not contain traversal segments.');
            }

            if (str_contains($segment, "\0")) {
                throw new InvalidArgumentException('The relative path contains an invalid character.');
            }
        }

        $trimmed = rtrim($path, '/');

        return $trimmed === '' ? '/' : $trimmed;
    }

    /**
     * The final path segment, used as the display name.
     */
    public static function basename(string $normalizedPath): string
    {
        $segments = array_filter(explode('/', $normalizedPath), static fn (string $s): bool => $s !== '');

        return (string) (end($segments) ?: 'file');
    }
}
