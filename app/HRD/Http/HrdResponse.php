<?php

declare(strict_types=1);

namespace app\HRD\Http;

final class HrdResponse
{
    /** @param array<string, string> $headers */
    private function __construct(
        private readonly string $format,
        private readonly mixed $body,
        private readonly int $status,
        private readonly array $headers = []
    ) {
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self('html', $html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /** @param array<string, mixed> $payload */
    public static function json(array $payload, int $status = 200): self
    {
        return new self('json', $payload, $status, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public static function redirect(string $location, int $status = 303): self
    {
        return new self('redirect', '', $status, ['Location' => $location]);
    }

    public static function file(string $content, string $contentType, string $filename, int $status = 200): self
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', basename($filename)) ?: 'download.bin';
        return new self('file', $content, $status, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($content),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public static function inlineFile(string $content, string $contentType, string $filename, int $status = 200): self
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', basename($filename)) ?: 'file.bin';
        return new self('file', $content, $status, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($content),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function format(): string
    {
        return $this->format;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): mixed
    {
        return $this->body;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function emit(): void
    {
        // Some PHP/SAPI combinations downgrade non-standard 4xx codes such as
        // 419 to 500 when using http_response_code(). Send an explicit status
        // line so CSRF failures remain distinguishable to browsers and tests.
        if ($this->status === 419) {
            header('HTTP/1.1 419 Page Expired', true, 419);
        } else {
            http_response_code($this->status);
        }
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($this->format === 'json') {
            $encoded = json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            echo $encoded === false
                ? '{"status":false,"message":"Respons tidak dapat diproses.","data":null,"errors":[]}'
                : $encoded;
            return;
        }

        echo (string) $this->body;
    }
}
