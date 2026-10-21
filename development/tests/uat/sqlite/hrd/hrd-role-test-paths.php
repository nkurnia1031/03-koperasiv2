<?php

declare(strict_types=1);

function hrdRoleTestPathWithin(string $candidate, string $parent): bool
{
    $candidate = rtrim(str_replace('\\', '/', $candidate), '/');
    $parent = rtrim(str_replace('\\', '/', $parent), '/');
    if (DIRECTORY_SEPARATOR === '\\') {
        $candidate = strtolower($candidate);
        $parent = strtolower($parent);
    }

    return $candidate === $parent || str_starts_with($candidate, $parent . '/');
}
