<?php

declare(strict_types=1);

/** The root route definitions for cooperative, public, and HRD workspaces.
 *
 * @return list<array<string, mixed>>
 */
return array_merge(
    require __DIR__ . '/member-routes.php',
    require __DIR__ . '/cooperative-public-routes.php',
    require __DIR__ . '/cooperative-access-routes.php',
    require __DIR__ . '/hrd-routes.php'
);
