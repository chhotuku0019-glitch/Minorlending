<?php
declare(strict_types=1);

/**
 * MINORUPI — Shared Request Bootstrap
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/firebase.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

// Do not leak PHP errors in production HTML/JSON responses
if (mu_config('app_env', 'production') === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}
