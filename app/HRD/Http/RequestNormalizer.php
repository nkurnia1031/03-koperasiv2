<?php

declare(strict_types=1);

namespace app\HRD\Http;

final class RequestNormalizer
{
    /** @return array<string, mixed> */
    public function input(mixed $request): array
    {
        $root = is_array($request)
            ? $request
            : (is_object($request) ? get_object_vars($request) : []);

        $nested = $root['input'] ?? [];
        if (is_object($nested)) {
            $nested = get_object_vars($nested);
        }
        if (!is_array($nested)) {
            $nested = [];
        }

        unset($root['input']);

        return array_replace($root, $nested);
    }

    /** @param array<string, string> $headers */
    public function csrfToken(mixed $request, array $headers = []): ?string
    {
        $input = $this->input($request);
        $token = $input['_hrd_csrf'] ?? null;
        if (is_string($token) && $token !== '') {
            return $token;
        }

        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, 'X-HRD-CSRF') === 0 && is_string($value)) {
                return $value;
            }
        }

        return null;
    }
}
