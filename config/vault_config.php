<?php
declare(strict_types=1);

/**
 * ============================================================================
 * Project     : endure_lead_vault
 * File        : config/vault_config.example.php
 * Version     : 1.0
 * Author      : ENDURE (@iendure)
 * Website     : https://endure.digital
 * GitHub      : https://github.com/iendure
 * YouTube     : https://www.youtube.com/@endure.digital
 * Description : Production configuration template for PHP + SQLite lead capture
 *               API and minimal CRM across multi-domain / multi-subdomain sites.
 * ============================================================================
 */

return [
    // Absolute path OUTSIDE public web root (e.g. /home/user/private_storage/leads.sqlite)
    'sqlite_path' => __DIR__ . '/../private_storage/endure_leads.sqlite',

    // Shared HMAC secret between QuantumCMS static build/runtime and this API
    // Generate with: openssl rand -hex 32
    'hmac_secret' => 'REPLACE_WITH_64_CHAR_RANDOM_HEX_SECRET',

    // Daily salt rotation pepper for privacy-preserving IP hashing
    // Generate with: openssl rand -hex 32
    'ip_hash_pepper' => 'REPLACE_WITH_SECOND_64_CHAR_RANDOM_HEX_SECRET',

    // Admin CRM credentials (store password_hash output from password_hash($pass, PASSWORD_ARGON2ID))

    // php -r 'echo password_hash("#Mi estas hejme", PASSWORD_ARGON2ID), PHP_EOL;'


    'admin_user' => 'endure',
    'admin_password_hash' => '$argon2id$v=19$m=65536,t=4,p=1$YVdDdE9ZaEQucnBCUm1HWA$dE0Y3rZSxwl1BaZ9tLfyGumfVbw94vKeDtflnkgkqqI',

    // Allowed root domains (any subdomain *.domain.tld is permitted automatically)
    'allowed_root_domains' => [
        'endure.digital',
        'ego.cx',
        'soy.cx',
        'triwy.com',
        'upzal.com',
        'zoith.com',
        'hangar.lat',
        'endure.digital',
        'ea.lat',
    ],

    // Allow empty Origin/Referer only when valid HMAC signature & non-browser/server relay is verified
    'allow_missing_origin_with_valid_hmac' => false,

    // Anti-noise / anti-bot thresholds
    'min_interaction_seconds' => 1.5,
    'max_future_skew_seconds' => 120,
    'max_token_age_seconds' => 86400,
    'rate_limit_ip_per_10min' => 8,
    'rate_limit_email_per_1hr' => 5,
    'max_history_items' => 25,
    'max_payload_bytes' => 65536,

    // Disposable email domain denylist (lowercase)
    'disposable_domains' => [
        'mailinator.com',
        'guerrillamail.com',
        '10minutemail.com',
        'tempmail.com',
        'throwaway.email',
        'yopmail.com',
        'trashmail.com',
        'sharklasers.com',
        'getnada.com',
    ],

    // Hashed-slug registry per book (optional map: book_slug -> hashed_slug or prefix)
    // If empty, API computes deterministic non-guessable HMAC slug using hmac_secret
    'hashed_slug_salt' => 'REPLACE_WITH_SLUG_SALT_HEX',
    'hashed_slug_prefix' => '/read/',

    // Optional ProcessWire webhook dispatch hook (disabled by default; enable when converting)
    'processwire_webhook' => [
        'enabled' => false,
        'endpoint_url' => '',
        'api_token' => '',
        'timeout_seconds' => 5,
    ],
];
