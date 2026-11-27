<?php

declare(strict_types=1);

try {
    $runnerTempValue = getenv('RUNNER_TEMP');
    $logPath = getenv('PAYROLL_UAT_SERVER_LOG');
    $workspaceValue = getenv('GITHUB_WORKSPACE');
    $runnerTemp = is_string($runnerTempValue) ? realpath($runnerTempValue) : false;
    $resolvedLog = is_string($logPath) ? realpath($logPath) : false;
    $workspace = is_string($workspaceValue) ? realpath($workspaceValue) : false;
    if (getenv('GITHUB_ACTIONS') !== 'true' || $runnerTemp === false || $resolvedLog === false
        || $workspace === false || is_link((string) $logPath) || dirname($resolvedLog) !== $runnerTemp
        || basename($resolvedLog) !== 'payroll-uat-server.log') {
        throw new RuntimeException('Log server UAT tidak dapat diverifikasi.');
    }

    $contents = file_get_contents($resolvedLog);
    if ($contents === false) {
        throw new RuntimeException('Log server UAT tidak dapat dibaca.');
    }

    $categories = [];
    $locations = [];
    foreach (preg_split('/\r?\n/', $contents) ?: [] as $line) {
        if (stripos($line, 'PHP Fatal error') !== false) {
            $category = 'PHP fatal error';
        } elseif (stripos($line, 'PHP Parse error') !== false) {
            $category = 'PHP parse error';
        } elseif (stripos($line, 'PHP Warning') !== false) {
            $category = 'PHP warning';
        } elseif (stripos($line, 'PHP Notice') !== false) {
            $category = 'PHP notice';
        } elseif (stripos($line, 'Uncaught ') !== false || stripos($line, '[HRD]') !== false) {
            $category = 'application exception';
        } else {
            continue;
        }

        $categories[$category] = true;
        $pathMatchCount = preg_match_all(
            '/([^\s"\'()]+\.php)(?:\s+on line\s+|:)(\d+)/',
            $line,
            $matches,
            PREG_SET_ORDER
        );
        if ($pathMatchCount === 0) {
            continue;
        }

        foreach ($matches as $match) {
            if (!str_contains($match[1], '/') && !str_contains($match[1], '\\')) {
                continue;
            }

            $reportedPath = realpath($match[1]);
            if ($reportedPath === false && !str_starts_with($match[1], DIRECTORY_SEPARATOR)) {
                $workspaceCandidate = $workspace . DIRECTORY_SEPARATOR . ltrim($match[1], '/\\');
                $reportedPath = realpath($workspaceCandidate);
            }

            if ($reportedPath === false || !str_starts_with($reportedPath, $workspace . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', substr($reportedPath, strlen($workspace) + 1));
            if (preg_match('/^[A-Za-z0-9._/-]+$/', $relativePath) === 1) {
                $locations[$category][$relativePath . ':' . $match[2]] = true;
            }
        }
    }
    if ($categories === []) {
        fwrite(STDOUT, "No recognized server error category was found in the temporary log.\n");
    } else {
        foreach (array_keys($categories) as $category) {
            $safeLocations = isset($locations[$category]) ? array_keys($locations[$category]) : [];
            $locationText = $safeLocations === [] ? '' : ' at ' . implode(', ', $safeLocations);
            fwrite(STDOUT, 'Payroll UAT server diagnostic: ' . $category . $locationText . '; details withheld.' . PHP_EOL);
        }
    }
} catch (Throwable) {
    fwrite(STDOUT, "Payroll UAT server diagnostics could not be safely classified.\n");
}
