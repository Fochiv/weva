<?php
declare(strict_types=1);

$rawPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = rawurldecode(is_string($rawPath) ? $rawPath : '/');
$segments = array_values(array_filter(explode('/', trim($path, '/')), static fn (string $part): bool => $part !== ''));

foreach ($segments as $segment) {
    if ($segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
        http_response_code(404);
        exit;
    }
}

$privateDirectories = [
    'config',
    'database',
    'storage',
    'includes',
    'views',
    'i18n',
    'attached_assets',
    'server',
    'tests',
];
foreach ($segments as $segment) {
    if (in_array(strtolower($segment), $privateDirectories, true)) {
        http_response_code(404);
        exit;
    }
}

$privateRootFiles = [
    'replit.md',
    'hostinger_deployment.md',
    'weva — maquettes mobiles (fr).pdf',
    'composer.json',
    'composer.lock',
    'package.json',
    'package-lock.json',
    'pnpm-lock.yaml',
    'yarn.lock',
];
if (count($segments) === 1 && in_array(strtolower($segments[0]), $privateRootFiles, true)) {
    http_response_code(404);
    exit;
}

$projectRoot = realpath(__DIR__ . '/..');
if ($projectRoot === false) {
    http_response_code(500);
    exit;
}

$candidate = realpath($projectRoot . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segments));
if ($candidate === false && $segments === []) {
    $candidate = $projectRoot;
}

if ($candidate === false) {
    http_response_code(404);
    exit;
}

$rootPrefix = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
if ($candidate !== $projectRoot && !str_starts_with($candidate, $rootPrefix)) {
    http_response_code(404);
    exit;
}

return false;
