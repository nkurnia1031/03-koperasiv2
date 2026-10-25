<?php

declare(strict_types=1);

namespace app\Cooperative\SuratKuasa;

use UnexpectedValueException;

final class SuratKuasaApprovalSnapshotValidator
{
    /** @param array<string,mixed> $letter */
    public static function assertRenderable(array $letter): void
    {
        if ((int) ($letter['approval_id'] ?? 0) <= 0) {
            throw new UnexpectedValueException('Persetujuan Surat Kuasa tidak valid.');
        }
    }
}
