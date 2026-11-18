<?php
/*
 * DEMO guard. Loaded before EVERY PHP request via auto_prepend_file (see start.ps1).
 *  - sends X-Robots-Tag: noindex, nofollow
 *  - injects <meta name="robots" content="noindex,nofollow"> and a visible
 *    "DEMO - not production" banner into every full HTML page
 *  - leaves AJAX/HTML fragments and non-HTML responses untouched
 * Single place for the banner, so pages that never include header.php
 * (login pages, standalone popups) are covered too.
 */
if (!defined('DEMO_GUARD_LOADED')) {
    define('DEMO_GUARD_LOADED', true);

    if (PHP_SAPI !== 'cli') {
        header('X-Robots-Tag: noindex, nofollow', true);
    }

    function demo_guard_is_html_response()
    {
        foreach (headers_list() as $h) {
            if (stripos($h, 'Content-Type:') === 0) {
                return stripos($h, 'text/html') !== false;
            }
        }
        return true; // PHP's default content type is text/html
    }

    function demo_guard_inject($html)
    {
        if (!demo_guard_is_html_response()) {
            return $html;
        }
        // only full pages: fragments returned to AJAX calls have no <head>/<body>
        // (\b so "<header" inside a fragment does not count as "<head")
        if (!preg_match('/<head\b/i', $html) && !preg_match('/<body\b/i', $html)) {
            return $html;
        }

        $meta = '<meta name="robots" content="noindex,nofollow">';
        $banner = '<div id="demo-banner" style="position:fixed;top:0;left:0;right:0;z-index:2147483647;'
            . 'background:#b71c1c;color:#fff;font:bold 12px/20px Arial,sans-serif;text-align:center;'
            . 'letter-spacing:.5px;pointer-events:none;opacity:.92">DEMO - not production</div>';

        if (stripos($html, 'name="robots"') === false) {
            if (preg_match('/<head\b[^>]*>/i', $html)) {
                $html = preg_replace('/<head\b[^>]*>/i', '$0' . $meta, $html, 1);
            } else {
                $html = $meta . $html;
            }
        }
        if (strpos($html, 'id="demo-banner"') === false) {
            if (preg_match('/<body\b[^>]*>/i', $html)) {
                $html = preg_replace('/<body\b[^>]*>/i', '$0' . $banner, $html, 1);
            } else {
                $html .= $banner;
            }
        }
        return $html;
    }

    ob_start('demo_guard_inject');
}
