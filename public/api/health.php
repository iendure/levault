<?php
declare(strict_types=1);

/**
 * ============================================================================
 * Project     : endure_lead_vault
 * File        : public/api/health.php
 * Version     : 1.0
 * Author      : ENDURE (@iendure)
 * Website     : https://endure.digital
 * GitHub      : https://github.com/iendure
 * YouTube     : https://www.youtube.com/@endure.digital
 * Description : Non-sensitive health and SQLite storage readiness probe.
 * ============================================================================
 */

$configPath = __DIR__ . '/../../config/vault_config.php';
if (!is_file($configPath)) {
    $configPath = __DIR__ . '/../../config/vault_config.example.php';
}
/** @var array<string, mixed> $cfg */
$cfg = require $configPath;

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$dbPath = (string)($cfg['sqlite_path'] ?? '');
$dbDir = $dbPath !== '' ? dirname($dbPath) : '';

echo json_encode([
    'ok' => true,
    'project' => 'endure_lead_vault',
    'version' => '1.0',
    'sqlite_dir_exists' => $dbDir !== '' && is_dir($dbDir),
    'sqlite_dir_writable' => $dbDir !== '' && is_writable($dbDir),
    'pdo_sqlite_loaded' => extension_loaded('pdo_sqlite'),
], JSON_UNESCAPED_SLASHES);
