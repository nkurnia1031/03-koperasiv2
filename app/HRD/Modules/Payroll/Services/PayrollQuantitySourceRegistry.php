<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

use InvalidArgumentException;
use Throwable;

final class PayrollQuantitySourceRegistry
{
    /** @var array<string,PayrollQuantitySourceProvider> */
    private array $providers = [];

    /** @param list<PayrollQuantitySourceProvider> $providers */
    public function __construct(array $providers)
    {
        foreach ($providers as $provider) {
            $code = trim($provider->code());
            if ($code === '' || isset($this->providers[$code])) {
                throw new InvalidArgumentException('Kode sumber kuantitas kosong atau duplikat.');
            }
            $this->providers[$code] = $provider;
        }
        ksort($this->providers, SORT_STRING);
    }

    public function resolve(string $sourceCode, PayrollQuantitySourceContext $context): PayrollQuantitySourceResult
    {
        $provider = $this->providers[$sourceCode] ?? null;
        if ($provider === null) {
            return PayrollQuantitySourceResult::unavailable('source_not_allowlisted');
        }

        try {
            $result = $provider->resolve($context);
            if ($result->status !== 'valid' || $result->unit === null || $result->quantity === null || $result->sourceHash === null) {
                return $result;
            }
            return $result->withSourceIdentity($sourceCode, $context->employeeId);
        } catch (Throwable) {
            return PayrollQuantitySourceResult::unavailable('provider_unavailable');
        }
    }
}
