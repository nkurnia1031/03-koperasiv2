<?php

declare(strict_types=1);

namespace Tests\HRD\Integration;

use app\HRD\Http\HrdResponse;
use app\HRD\Http\NotFoundResponder;
use app\HRD\Kernel\ModuleRegistry;
use PHPUnit\Framework\TestCase;
use router\RouteRegistry;

final class HrdIntegrationContractTest extends TestCase
{
    public function testRootRegistryPublishesHrdRoutesAndAliases(): void
    {
        $registry = new RouteRegistry(require dirname(__DIR__, 4) . '/router/routes.php');

        foreach (['HRD-Dashboard', 'HRD-ESS'] as $routeName) {
            $route = $registry->resolve($routeName);
            self::assertIsArray($route);
            self::assertSame('hrd', $route['workspace']);
            self::assertSame('migrated', $route['status']);
            self::assertSame($routeName, $route['route']);
        }
    }

    public function testUnknownHtmlAndApiRoutesReturnFriendly404(): void
    {
        $responder = new NotFoundResponder();
        $html = $responder->forRequest('Tidak-Ada', 'text/html');
        $json = $responder->forRequest('Tidak-Ada-Api', 'application/json');

        self::assertSame(404, $html->status());
        self::assertSame('html', $html->format());
        self::assertStringContainsString('Halaman tidak ditemukan', $html->body());
        self::assertSame(404, $json->status());
        self::assertSame('json', $json->format());
        self::assertFalse($json->body()['status']);
    }

    public function testFileResponseUsesSafeDownloadHeaders(): void
    {
        $response = HrdResponse::file('xlsx-content', 'application/test', '../laporan saya.xlsx');

        self::assertSame('file', $response->format());
        self::assertSame('attachment; filename="laporan-saya.xlsx"', $response->headers()['Content-Disposition']);
        self::assertSame('nosniff', $response->headers()['X-Content-Type-Options']);
        self::assertSame('12', $response->headers()['Content-Length']);
    }

    public function testProjectedHrdRoutesHaveKnownResponseAndMutationMetadata(): void
    {
        foreach ((new ModuleRegistry())->all() as $module) {
            foreach ($module['routes'] as $name => $route) {
                self::assertContains($route['response'], ['html', 'json', 'redirect', 'file'], $name);
                self::assertNotSame('', $route['permission'], $name);
                if (array_intersect($route['methods'], ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                    self::assertNotSame('html', $route['response'], $name);
                }
            }
        }
    }
}
