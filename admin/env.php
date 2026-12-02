<?php
/*
 * DEMO environment loader. Reads demo/.env (one level above this folder).
 * Fails closed: refuses to run unless DB_NAME is exactly "ayushman_demo".
 */
if (!function_exists('demo_env')) {
    function demo_env_load()
    {
        static $vars = null;
        if ($vars !== null) {
            return $vars;
        }
        $vars = array();
        $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        if (!is_readable($file)) {
            http_response_code(500);
            die('DEMO: .env not found. Run setup.ps1 first.');
        }
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            http_response_code(500);
            die('DEMO: .env could not be read.');
        }
        foreach ($lines as $i => $line) {
            if ($i === 0) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line); // tolerate a UTF-8 BOM
            }
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            list($k, $v) = explode('=', $line, 2);
            $vars[trim($k)] = trim($v, " \t\"'");
        }
        if (!isset($vars['DB_NAME']) || $vars['DB_NAME'] !== 'ayushman_demo') {
            http_response_code(500);
            die('DEMO: refusing to run - DB_NAME must be exactly ayushman_demo.');
        }
        return $vars;
    }

    function demo_env($key, $default = '')
    {
        $v = demo_env_load();
        return isset($v[$key]) ? $v[$key] : $default;
    }
}

if (!defined('HOST')) {
    // The comparison tests (tests/web) run a server against one of two test copies of the database. Only these
    // two names are accepted; anything else is the demo database.
    $demo_parity_db = getenv('AYUSHMAN_PARITY_DB');
    define('HOST', demo_env('DB_HOST', '127.0.0.1'));
    define('USER', demo_env('DB_USER'));
    define('PASS', demo_env('DB_PASS'));
    define('DB', in_array($demo_parity_db, array('ayushman_demo_parity_php', 'ayushman_demo_parity_py'), true)
        ? $demo_parity_db : demo_env('DB_NAME'));
}
