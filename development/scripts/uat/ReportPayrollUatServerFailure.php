<?php

declare(strict_types=1);

try {
    $runnerTempValue = getenv('RUNNER_TEMP');
    $logPath = getenv('PAYROLL_UAT_SERVER_LOG');
    $runnerTemp = is_string($runnerTempValue) ? realpath($runnerTempValue) : false;
    $resolvedLog = is_string($logPath) ? realpath($logPath) : false;
    if (getenv('GITHUB_ACTIONS') !== 'true' || $runnerTemp === false || $resolvedLog === false
        || is_link((string) $logPath) || dirname($resolvedLog) !== $runnerTemp
        || basename($resolvedLog) !== 'payroll-uat-server.log') {
        throw new RuntimeException('Log server UAT tidak dapat diverifikasi.');
    }

    $contents = file_get_contents($resolvedLog);
    if ($contents === false) {
        throw new RuntimeException('Log server UAT tidak dapat dibaca.');
    }

    $categories = [];
    foreach (preg_split('/\r?\n/', $contents) ?: [] as $line) {
        if (stripos($line, 'PHP Fatal error') !== false) {
            $categories['PHP fatal error'] = true;
        } elseif (stripos($line, 'PHP Parse error') !== false) {
            $categories['PHP parse error'] = true;
        } elseif (stripos($line, 'PHP Warning') !== false) {
            $categories['PHP warning'] = true;
        } elseif (stripos($line, 'PHP Notice') !== false) {
            $categories['PHP notice'] = true;
        } elseif (stripos($line, 'Uncaught ') !== false || stripos($line, '[HRD]') !== false) {
            $categories['application exception'] = true;
        }
    }
    if ($categories === []) {
        fwrite(STDOUT, "No recognized server error category was found in the temporary log.\n");
    } else {
        foreach (array_keys($categories) as $category) {
            fwrite(STDOUT, 'Payroll UAT server diagnostic: ' . $category . ' detected; details withheld.' . PHP_EOL);
        }
    }
} catch (Throwable) {
    fwrite(STDOUT, "Payroll UAT server diagnostics could not be safely classified.\n");
}
