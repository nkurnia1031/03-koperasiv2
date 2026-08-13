<?php

declare(strict_types=1);

namespace Tests\Cooperative;

use app\SHUController;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class SHUControllerTest extends TestCase
{
    public function testMemberScopeOverridesRequestedMemberFilter(): void
    {
        $controller = new SHUController();
        $actor = (object) ['level' => 'Anggota', 'idAnggota' => 27];
        $actorProperty = new ReflectionProperty($controller, 'actor');
        $actorProperty->setValue($controller, $actor);

        $model = new class {
            public mixed $statement = null;

            public function setStatement(mixed $statement): self
            {
                $this->statement = $statement;
                return $this;
            }
        };

        self::assertSame($model, $controller->setModelBefore($model));
        self::assertNotNull($model->statement);
        self::assertSame([27], $model->statement->values());
    }
}
