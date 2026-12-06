<?php

$userProfile = getenv('USERPROFILE') ?: '';
$localAppData = getenv('LOCALAPPDATA') ?: '';

$firstExisting = static function (array $candidates, string $fallback): string {
    foreach ($candidates as $candidate) {
        if ($candidate && is_file($candidate)) {
            return $candidate;
        }
    }

    return $fallback;
};

return [
    // The runner is intended for a local coursework demo. Public deployments
    // must run untrusted code in a separate container or judge service.
    'timeout_seconds' => 3.0,
    'max_code_bytes' => 30000,
    'max_output_bytes' => 65536,
    'executables' => [
        'python' => getenv('CODEWIZE_PYTHON') ?: $firstExisting([
            $userProfile ? $userProfile . '\\.cache\\codex-runtimes\\codex-primary-runtime\\dependencies\\python\\python.exe' : '',
            $localAppData ? $localAppData . '\\Programs\\Python\\Python314\\python.exe' : '',
            $localAppData ? $localAppData . '\\Programs\\Python\\Python313\\python.exe' : '',
            $localAppData ? $localAppData . '\\Programs\\Python\\Python312\\python.exe' : '',
            $localAppData ? $localAppData . '\\Programs\\Python\\Python311\\python.exe' : '',
        ], PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3'),
        'javascript' => getenv('CODEWIZE_NODE') ?: $firstExisting([
            getenv('ProgramFiles') ? getenv('ProgramFiles') . '\\nodejs\\node.exe' : '',
        ], 'node'),
    ],
];
