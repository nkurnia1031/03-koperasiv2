<?php

declare(strict_types=1);

namespace Tests\HRD\Runtime;

use app\HRD\Contracts\HrValidationException;
use app\HRD\Http\HrdResponse;
use app\HRD\Http\HrdRuntime;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HrdRuntimeTest extends TestCase
{
    public function testHtmlAndJsonRoutesKeepTheirDeclaredResponseType(): void
    {
        $runtime = new HrdRuntime();

        $html = $runtime->respond($this->route('html'), static fn (): string => '<h1>HRD</h1>');
        $json = $runtime->respond($this->route('json'), static fn (): array => [
            'status' => true, 'message' => 'OK', 'data' => [], 'errors' => [],
        ]);

        self::assertSame(200, $html->status());
        self::assertSame('html', $html->format());
        self::assertSame(200, $json->status());
        self::assertSame('json', $json->format());
    }

    public function testFileRouteRequiresExplicitFileResponse(): void
    {
        $response = (new HrdRuntime())->respond(
            $this->route('file'),
            static fn (): HrdResponse => HrdResponse::file('xlsx', 'application/test', 'report.xlsx')
        );

        self::assertSame(200, $response->status());
        self::assertSame('file', $response->format());
        self::assertSame('attachment; filename="report.xlsx"', $response->headers()['Content-Disposition']);
    }

    public function testResponseMismatchIsSanitizedAsServerError(): void
    {
        $response = (new HrdRuntime())->respond(
            $this->route('html'),
            static fn (): array => ['raw' => 'array']
        );

        self::assertSame(500, $response->status());
        self::assertSame('html', $response->format());
        self::assertStringNotContainsString('array', (string) $response->body());
    }

    public function testHtmlRouteMayRedirectBeforeRendering(): void
    {
        $response = (new HrdRuntime())->respond(
            $this->route('html'),
            static fn (): HrdResponse => HrdResponse::redirect('HRD-Dashboard')
        );

        self::assertSame(303, $response->status());
        self::assertSame('redirect', $response->format());
        self::assertSame('HRD-Dashboard', $response->headers()['Location']);
    }

    public function testDeclaredRedirectAndFileHandlersMustReturnResponseObjects(): void
    {
        $runtime = new HrdRuntime();

        $redirect = $runtime->respond($this->route('redirect'), static fn (): array => []);
        $file = $runtime->respond($this->route('file'), static fn (): string => 'raw bytes');

        self::assertSame(500, $redirect->status());
        self::assertSame(500, $file->status());
        self::assertSame('html', $redirect->format());
        self::assertSame('html', $file->format());
    }

    public function testDomainValidationFailureRetainsAUsefulJsonResponse(): void
    {
        $response = (new HrdRuntime())->respond(
            $this->route('json'),
            static fn (): array => throw new HrValidationException('Periksa input.', ['name' => ['Wajib diisi.']])
        );

        self::assertSame(422, $response->status());
        self::assertSame('json', $response->format());
        self::assertSame('Periksa input.', $response->body()['message']);
        self::assertSame(['Wajib diisi.'], $response->body()['errors']['name']);
    }

    public function testUnexpectedHandlerFailureDoesNotExposeDetails(): void
    {
        $response = (new HrdRuntime())->respond(
            $this->route('json'),
            static fn (): array => throw new RuntimeException('SQLSTATE private database detail')
        );

        self::assertSame(500, $response->status());
        self::assertSame('json', $response->format());
        self::assertStringNotContainsString('SQLSTATE', $response->body()['message']);
    }

    /** @return array<string, mixed> */
    private function route(string $response): array
    {
        return ['response' => $response];
    }
}
