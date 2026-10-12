<?php

declare(strict_types=1);

namespace app\HRD\Modules\Payroll\Services;

final class PayrollQuantitySourceResult
{
    /**
     * @param array{start:string,end:string}|null $sourcePeriod
     * @param list<int|string> $sourceIds
     * @param array<string,mixed> $sourceMetadata
     */
    private function __construct(
        public readonly string $status,
        public readonly ?string $unit,
        public readonly ?float $quantity,
        public readonly ?array $sourcePeriod,
        public readonly array $sourceIds,
        public readonly ?string $cutoff,
        public readonly ?string $validatedAt,
        public readonly ?string $approvedAt,
        public readonly ?string $sourceHash,
        public readonly ?string $reason,
        public readonly array $sourceMetadata = []
    ) {
    }

    /**
     * @param array{start:string,end:string} $sourcePeriod
     * @param list<int|string> $sourceIds
     * @param array<string,mixed> $sourceMetadata
     */
    public static function valid(
        string $unit,
        float|int $quantity,
        array $sourcePeriod,
        array $sourceIds,
        string $cutoff,
        ?string $validatedAt = null,
        ?string $approvedAt = null,
        array $sourceMetadata = []
    ): self {
        $quantity = (float) $quantity;
        if (trim($unit) === '' || !is_finite($quantity) || $quantity < 0
            || trim((string) ($sourcePeriod['start'] ?? '')) === ''
            || trim((string) ($sourcePeriod['end'] ?? '')) === ''
            || $sourcePeriod['start'] > $sourcePeriod['end']
            || trim($cutoff) === ''
        ) {
            return self::invalid('source_contract_invalid');
        }

        $sourceIds = array_values(array_filter($sourceIds, static fn (mixed $id): bool => is_int($id) || (is_string($id) && $id !== '')));
        $hashPayload = [
            'unit' => $unit,
            'quantity' => round($quantity, 2),
            'source_period' => $sourcePeriod,
            'source_ids' => $sourceIds,
            'cutoff' => $cutoff,
            'validated_at' => $validatedAt,
            'approved_at' => $approvedAt,
            'source_metadata' => $sourceMetadata,
        ];
        $sourceHash = hash('sha256', json_encode($hashPayload, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?: '');

        return new self('valid', $unit, $quantity, $sourcePeriod, $sourceIds, $cutoff, $validatedAt, $approvedAt, $sourceHash, null, $sourceMetadata);
    }

    public static function unavailable(string $reason): self
    {
        return new self('unavailable', null, null, null, [], null, null, null, null, $reason, []);
    }

    public static function invalid(string $reason): self
    {
        return new self('invalid', null, null, null, [], null, null, null, null, $reason, []);
    }

    public function withSourceIdentity(string $sourceCode, int $employeeId): self
    {
        if ($this->status !== 'valid' || $this->unit === null || $this->quantity === null || $this->sourcePeriod === null || $this->cutoff === null) {
            return $this;
        }

        return self::valid(
            unit: $this->unit,
            quantity: $this->quantity,
            sourcePeriod: $this->sourcePeriod,
            sourceIds: $this->sourceIds,
            cutoff: $this->cutoff,
            validatedAt: $this->validatedAt,
            approvedAt: $this->approvedAt,
            sourceMetadata: array_merge($this->sourceMetadata, [
                'source_code' => $sourceCode,
                'employee_id' => $employeeId,
            ])
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'unit' => $this->unit,
            'quantity' => $this->quantity,
            'source_period' => $this->sourcePeriod,
            'source_ids' => $this->sourceIds,
            'cutoff' => $this->cutoff,
            'validated_at' => $this->validatedAt,
            'approved_at' => $this->approvedAt,
            'source_hash' => $this->sourceHash,
            'reason' => $this->reason,
            'source_metadata' => $this->sourceMetadata,
        ];
    }
}
