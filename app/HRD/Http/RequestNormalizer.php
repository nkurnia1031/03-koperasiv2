<?php

declare(strict_types=1);

namespace app\HRD\Http;

final class RequestNormalizer
{
    /** @return array<string, mixed> */
    public function input(mixed $request): array
    {
        $root = $this->arrayValue($request);
        if (!is_array($root)) {
            $root = [];
        }

        $nested = $root['input'] ?? [];
        $nested = $this->arrayValue($nested);
        if (!is_array($nested)) {
            $nested = [];
        }

        unset($root['input']);

        return array_replace($root, $nested);
    }

    private function arrayValue(mixed $value): mixed
    {
        if (is_object($value)) {
            $value = get_object_vars($value);
        }
        if (!is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = $this->arrayValue($item);
        }

        return $value;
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
