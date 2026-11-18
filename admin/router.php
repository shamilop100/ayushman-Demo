<?php
/*
 * Router for the PHP built-in server (docroot = demo/admin). Start with start.ps1.
 *   /                -> admin/index.php (redirects to /user/)
 *   /user/...        -> User/ (Windows paths are case-insensitive)
 *   /demo-status     -> isolation status page (DB name, host, .env source; never the password)
 *   URLs with "//"   -> 301 to the normalised path (legacy code builds $ROOT_URI.'/assets/...')
 *   blocked          -> env.php, demo_guard.php, router.php, *.sql, *.log, dotfiles
 */
$uri  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
// split manually: parse_url('//assets/x') would treat "assets" as a host name
$qpos  = strpos($uri, '?');
$path  = $qpos === false ? $uri : substr($uri, 0, $qpos);
$query = $qpos === false ? '' : substr($uri, $qpos + 1);
$path  = $path === '' ? '/' : $path;   // raw (still URL-encoded), used for redirects

header('X-Robots-Tag: noindex, nofollow', true);

// 1) collapse duplicate slashes
if (strpos($path, '//') !== false) {
    $clean = preg_replace('#/{2,}#', '/', $path);
    header('Location: ' . $clean . ($query !== '' ? '?' . $query : ''), true, 301);
    return true;
}

// 2) never serve internals
$decoded = rawurldecode($path);          // decoded, used for blocking (so %2e etc. cannot sneak past)
$lower = strtolower($decoded);
if (preg_match('#(^|/)\.#', $decoded)
    || in_array($lower, array('/env.php', '/demo_guard.php', '/router.php'), true)
    || preg_match('#\.(sql|log|bak|zip|ini)$#', $lower)
    || preg_match('#(^|/)error_log$#', $lower)) {
    http_response_code(404);
    echo 'Not found';
    return true;
}

// 3) robots.txt
if ($lower === '/robots.txt') {
    header('Content-Type: text/plain');
    echo "User-agent: *\nDisallow: /\n";
    return true;
}

// 4) demo status page
if ($lower === '/demo-status' || $lower === '/demo-status/') {
    require_once __DIR__ . '/demo_guard.php'; // auto_prepend_file does not wrap the router script itself
    require __DIR__ . '/demo_status.php';
    return true;
}

// 5) everything else: let the built-in server serve the file / PHP script
return false;
