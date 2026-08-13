<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use app\LogController;
use PHPUnit\Framework\TestCase;

final class LogControllerTest extends TestCase
{
    public function testLogPayloadRedactsSensitiveFieldsBeforeRendering(): void
    {
        $row = (object) [
            'tipe' => 'Normal',
            'tambahan' => json_encode([
                'request' => [
                    'password' => 'hash-or-secret',
                    'nested' => ['token' => 'token-value'],
                    'name' => 'Admin',
                ],
            ], JSON_THROW_ON_ERROR),
        ];
        $model = (object) ['data' => collect([$row])];

        $result = (new LogController())->setModelAfter($model);
        $payload = json_decode((string) $result->data->first()->tambahan, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('[REDACTED]', $payload['request']['password']);
        self::assertSame('[REDACTED]', $payload['request']['nested']['token']);
        self::assertSame('Admin', $payload['request']['name']);
        self::assertStringNotContainsString('hash-or-secret', (string) $result->data->first()->tambahan);
    }
}
