<?php

declare(strict_types=1);

final class Payroll28CUatFixturePolicy
{
    public static function allowed(
        string $githubActions,
        string $ciEnabled,
        string $target,
        string $configuredDatabase,
        string $connectedDatabase,
        string $host,
        int $port,
        string $environment
    ): bool {
        return $githubActions === 'true'
            && $ciEnabled === '1'
            && Payroll28BProvisioningPolicy::validCiTarget($target)
            && $configuredDatabase === $target
            && $connectedDatabase === $target
            && Payroll28BProvisioningPolicy::localEndpointAllowed($host, $environment, $port);
    }
}
