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
    $pageRequests = [];
    foreach (preg_split('/\r?\n/', $contents) ?: [] as $line) {
        if (preg_match(
            '/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) index_stage=(index_entry|session_start_complete|autoload_complete|environment_loaded|qr_library_loaded|csrf_initialized|renderer_initialized|hrd_access_checked|route_parsed|route_resolution_complete|route_not_found|authorization_complete|guard_response_4xx|guard_response_500|guard_response_other|controller_construction_start|controller_construction_failure|controller_constructed|hrd_handler_complete|legacy_handler_complete|response_emit_start|response_emit_complete)\s*$/',
            $line,
            $indexStageMatch
        ) === 1) {
            $pageRequests[$indexStageMatch[1]]['index_stages'][$indexStageMatch[2]] = true;
        }
        if (preg_match(
            '/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) authorization_failure=(generic_exception)\s*$/',
            $line,
            $authorizationFailureMatch
        ) === 1) {
            $pageRequests[$authorizationFailureMatch[1]]['authorization_failures'][$authorizationFailureMatch[2]] = true;
        }
        if (preg_match(
            '/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) controller_failure=(parse_error|type_error|database_exception|class_not_found|undefined_method|undefined_function|abstract_class|php_error|runtime_exception|other_exception)\s*$/',
            $line,
            $controllerFailureMatch
        ) === 1) {
            $pageRequests[$controllerFailureMatch[1]]['controller_failures'][$controllerFailureMatch[2]] = true;
        }
        if (preg_match(
            '/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) controller_failure_site=(composer_autoload|hrd_controller_constructor|salary_assignment_constructor|other_constructor|unknown)\s*$/',
            $line,
            $controllerFailureSiteMatch
        ) === 1) {
            $pageRequests[$controllerFailureSiteMatch[1]]['controller_failure_sites'][$controllerFailureSiteMatch[2]] = true;
        }
        if (preg_match(
            '/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) controller_failure_detail=([a-z_]{1,48})\s*$/',
            $line,
            $controllerFailureDetailMatch
        ) === 1) {
            $pageRequests[$controllerFailureDetailMatch[1]]['controller_failure_details'][$controllerFailureDetailMatch[2]] = true;
        }
        if (preg_match(
            '/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) router_stage=(router_start|autoload_complete|scope_check_complete|index_start)\s*$/',
            $line,
            $routerMatch
        ) === 1) {
            $pageRequests[$routerMatch[1]]['router_stages'][$routerMatch[2]] = true;
        }
        if (preg_match('/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) route_scope=(payroll_components|payroll|payroll_action|login|other)\s*$/', $line, $routeMatch) === 1) {
            $pageRequests[$routeMatch[1]]['route_scope'] = $routeMatch[2];
        }
        if (preg_match('/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) failed_route=([A-Za-z][A-Za-z0-9_-]{0,95}) handler=([A-Za-z_][A-Za-z0-9_]{0,95})::([A-Za-z_][A-Za-z0-9_]{0,95})\s*$/', $line, $failedRouteMatch) === 1) {
            $pageRequests[$failedRouteMatch[1]]['failed_route'] = $failedRouteMatch[2];
            $pageRequests[$failedRouteMatch[1]]['failed_handler'] = $failedRouteMatch[3] . '::' . $failedRouteMatch[4];
        }
        if (preg_match('~\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) php_location=([A-Za-z0-9._/-]+):([0-9]+)\s*$~', $line, $locationMatch) === 1) {
            $pageRequests[$locationMatch[1]]['php_locations'][$locationMatch[2] . ':' . $locationMatch[3]] = true;
        }
        if (preg_match(
            '/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) page_stage=(page_context_start|page_context_complete|page_payload_start|page_payload_complete|view_render_start|view_render_complete)\s*$/',
            $line,
            $stageMatch
        ) === 1) {
            $pageRequests[$stageMatch[1]]['stages'][$stageMatch[2]] = true;
        }
        if (preg_match('/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) page_failure_stage=(page_context|page_payload)\s*$/', $line, $failureMatch) === 1) {
            $pageRequests[$failureMatch[1]]['failure_stages'][$failureMatch[2]] = true;
        }
        if (preg_match('/\[DEBUG-P28B-20261127\] request_id=([a-f0-9]{16}) response_status=([0-9]{1,3}) fatal=([01])\s*$/', $line, $responseMatch) === 1) {
            $pageRequests[$responseMatch[1]]['status'] = (int) $responseMatch[2];
            $pageRequests[$responseMatch[1]]['fatal'] = $responseMatch[3] === '1';
        }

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
            if (preg_match('~^[A-Za-z0-9._/-]+$~', $relativePath) === 1) {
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
    foreach ($pageRequests as $requestId => $request) {
        $status = $request['status'] ?? 0;
        $fatal = $request['fatal'] ?? false;
        $guardClientError = $status >= 400 && $status < 500
            && isset($request['index_stages']['guard_response_4xx']);
        $payrollAction = ($request['route_scope'] ?? '') === 'payroll_action';
        if ($status < 500 && !$fatal && !$guardClientError && !$payrollAction) {
            continue;
        }

        $safeRouterStages = isset($request['router_stages']) ? implode(', ', array_keys($request['router_stages'])) : 'none';
        $safeIndexStages = isset($request['index_stages']) ? implode(', ', array_keys($request['index_stages'])) : 'none';
        $safeStages = isset($request['stages']) ? implode(', ', array_keys($request['stages'])) : 'none';
        $safeFailures = isset($request['failure_stages']) ? implode(', ', array_keys($request['failure_stages'])) : 'none';
        $safeAuthorizationFailures = isset($request['authorization_failures']) ? implode(', ', array_keys($request['authorization_failures'])) : 'none';
        $safeControllerFailures = isset($request['controller_failures']) ? implode(', ', array_keys($request['controller_failures'])) : 'none';
        $safeControllerFailureSites = isset($request['controller_failure_sites']) ? implode(', ', array_keys($request['controller_failure_sites'])) : 'none';
        $safeControllerFailureDetails = isset($request['controller_failure_details']) ? implode(', ', array_keys($request['controller_failure_details'])) : 'none';
        $safeLocations = isset($request['php_locations']) ? implode(', ', array_keys($request['php_locations'])) : 'none';
        $safeFailedRoute = isset($request['failed_route']) ? ' route=' . $request['failed_route'] : '';
        $safeFailedHandler = isset($request['failed_handler']) ? ' handler=' . $request['failed_handler'] : '';
        $failureType = $guardClientError
            ? 'observed HTTP guard 4xx'
            : ($status >= 500
                ? 'HTTP server error'
                : ($fatal ? 'PHP fatal error' : 'payroll action HTTP ' . $status));
        $routeScope = $request['route_scope'] ?? 'unknown';
        fwrite(STDOUT, 'Payroll UAT page diagnostic: request_id=' . $requestId . ' ' . $failureType . ' on ' . $routeScope
            . ';' . $safeFailedRoute . $safeFailedHandler
            . '; router_stages=' . $safeRouterStages . '; index_stages=' . $safeIndexStages . '; page_stages=' . $safeStages
            . '; failure_stages=' . $safeFailures . '; authorization_failures=' . $safeAuthorizationFailures
            . '; controller_failures=' . $safeControllerFailures . '; controller_failure_sites=' . $safeControllerFailureSites
            . '; controller_failure_details=' . $safeControllerFailureDetails
            . '; php_locations=' . $safeLocations . '.' . PHP_EOL);
    }
} catch (Throwable) {
    fwrite(STDOUT, "Payroll UAT server diagnostics could not be safely classified.\n");
}
