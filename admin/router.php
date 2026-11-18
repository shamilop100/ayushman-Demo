<?php
/*
 * Router for the PHP built-in server (docroot = demo/admin). Start with start.ps1.
 *   /                -> admin/index.php (redirects to /user/)
 *   /user/...        -> User/ (works because Windows paths are case-insensitive)
 *   /demo-status     -> isolation status page (DB name, host, .env source; never the password)
 *   URLs with "//"   -> 301 to the normalised path (legacy code builds $ROOT_URI.'/assets/...')
 *   blocked (404)    -> backslashes, ":", ".." segments, trailing dot/space (Windows path tricks),
 *                       dotfiles, env.php, demo_guard.php, demo_status.php, router.php,
 *                       *.sql/log/bak/zip/ini, error_log
 * robots.txt is a real file in the docroot.
 */
$uri  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
// split manually: parse_url('//assets/x') would treat "assets" as a host name
$qpos  = strpos($uri, '?');
$path  = $qpos === false ? $uri : substr($uri, 0, $qpos);
$query = $qpos === false ? '' : substr($uri, $qpos + 1);
$path  = $path === '' ? '/' : $path;     // raw (still URL-encoded)

header('X-Robots-Tag: noindex, nofollow', true);

function demo_router_not_found()
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not found';
    return true;
}

// decode repeatedly so double-encoding (%255c) cannot hide anything
$decoded = $path;
for ($i = 0; $i < 3; $i++) {
    $next = rawurldecode($decoded);
    if ($next === $decoded) { break; }
    $decoded = $next;
}
$lower = strtolower($decoded);

// 1) Windows path tricks and traversal -> never resolve, never redirect
if (strpos($decoded, '\\') !== false                 // backslash (also blocks "/\evil.com" open redirect)
    || strpos($decoded, ':') !== false                // drive letters, NTFS streams (::$DATA)
    || strpos($decoded, "\0") !== false
    || preg_match('#(^|/)\.\.(/|$)#', $decoded)       // .. segment
    || preg_match('#[. ]+(/|$)#', $decoded)           // trailing dot/space on any segment ("env.php.")
    || preg_match('#(^|/)\.#', $decoded)) {           // dotfiles (.env, .htaccess, .git)
    return demo_router_not_found();
}

// 2) collapse duplicate slashes (path is now known to be a plain local path)
if (strpos($path, '//') !== false) {
    $clean = '/' . ltrim(preg_replace('#/{2,}#', '/', $path), '/');
    header('Location: ' . $clean . ($query !== '' ? '?' . $query : ''), true, 301);
    return true;
}

// 3) never serve internals
if (in_array($lower, array('/env.php', '/demo_guard.php', '/demo_status.php', '/router.php'), true)
    || preg_match('#\.(sql|log|bak|zip|ini)$#', $lower)
    || preg_match('#(^|/)error_log$#', $lower)) {
    return demo_router_not_found();
}

// 4) demo status page
if ($lower === '/demo-status' || $lower === '/demo-status/') {
    require_once __DIR__ . '/demo_guard.php'; // auto_prepend_file does not wrap the router script itself
    require __DIR__ . '/demo_status.php';
    return true;
}

// 5) directory without trailing slash -> 301 to "dir/" (what Apache does). Without this,
//    /Admin/Drugs runs Drugs/index.php, whose relative redirect "front_end/index.php"
//    then resolves against /Admin/ and 404s.
if (substr($path, -1) !== '/' && is_dir(__DIR__ . $decoded)) {
    header('Location: ' . $path . '/' . ($query !== '' ? '?' . $query : ''), true, 301);
    return true;
}

// 6) everything else: let the built-in server serve the file / PHP script
return false;
