<?php
declare(strict_types=1);

function vault_debug_log_path(): string
{
    $base = dirname(__DIR__) . '/private_storage';
    if (!is_dir($base)) {
        @mkdir($base, 0700, true);
    }
    return $base . '/vault_debug.log';
}

function vault_debug_redact(array $ctx): array
{
    $sensitive = ['password', 'admin_password_hash', 'hash_salt', 'token', 'csrf_token', 'authorization'];
    $clean = [];
    foreach ($ctx as $k => $v) {
        $keyStr = (string)$k;
        if (in_array(strtolower($keyStr), $sensitive, true)) {
            $clean[$keyStr] = '[REDACTED]';
        } elseif (is_array($v)) {
            $clean[$keyStr] = vault_debug_redact($v);
        } else {
            $clean[$keyStr] = $v;
        }
    }
    return $clean;
}

function vault_debug_record(string $level, string $message, array $context = []): void
{
    $entry = [
        'ts' => gmdate('c'),
        'level' => strtoupper($level),
        'message' => $message,
        'uri' => (string)($_SERVER['REQUEST_URI'] ?? ''),
        'method' => (string)($_SERVER['REQUEST_METHOD'] ?? ''),
        'context' => vault_debug_redact($context),
    ];
    $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (is_string($line)) {
        @file_put_contents(vault_debug_log_path(), $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
