<?php
/*
 * Regression check: NOTES popup image URLs (admin/modal_notes_view.php).
 *
 * The popup used to build image URLs from a hardcoded XAMPP address
 * (http://localhost/FRZ_PROJECTS/...) and a path that collapsed to /Admin/images/...,
 * so every uploaded note image showed as a broken icon.
 *
 * Checks (read-only, no network, no DB writes):
 *  - stored "../images/<Folder>/<file>" resolves to /Admin/Drugs/images/<Folder>/<file>;
 *  - stored "images/<file>" (no "../") resolves too;
 *  - empty / missing-file / path-traversal values fall back to the No_Image placeholder;
 *  - every notes.photo in the demo database resolves to a file that exists on disk
 *    or to the placeholder (never to a URL that cannot load);
 *  - the URL uses the demo host from constant-values.php, not the old hardcoded one.
 *
 * Run from the demo folder:   tools\php\php.exe tests\check_notes_popup_images.php
 * Exit code 0 = pass, 1 = fail.
 */
$admin = realpath(__DIR__ . '/../admin');
require_once $admin . '/env.php';              // dies unless DB_NAME is exactly ayushman_demo
require_once $admin . '/constant-values.php';  // $ROOT_URI

ob_start();                                     // the popup file also prints its modal HTML
require_once $admin . '/modal_notes_view.php';
ob_end_clean();

$fail = array();
$placeholder = rtrim($ROOT_URI, '/') . '/Admin/Drugs/images/No_Image.png';
$dir = $admin . '/Admin/Drugs/images/Natural_contents';

// a real file to point at (the folder always has .gitkeep; use any image if present)
$real = null;
foreach ((array) glob($dir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) as $f) { $real = basename($f); break; }
if ($real === null) {
    $real = 'check_tmp_' . getmypid() . '.png';
    file_put_contents($dir . '/' . $real, 'x');
    $tmp = $dir . '/' . $real;
}
$expect = rtrim($ROOT_URI, '/') . '/Admin/Drugs/images/Natural_contents/' . $real;

$cases = array(
    'stored ../images path'     => array('../images/Natural_contents/' . $real, $expect),
    'stored images/ path'       => array('images/Natural_contents/' . $real, $expect),
    'empty value'               => array('', $placeholder),
    'missing file'              => array('../images/Natural_contents/does_not_exist.jpg', $placeholder),
    'path traversal'            => array('../../../../etc/passwd', $placeholder),
    'traversal inside path'     => array('../images/Natural_contents/../../../env.php', $placeholder),
    'No_Image stored value'     => array('../images/No_Image.png', $placeholder),
);
foreach ($cases as $name => $c) {
    $got = notes_popup_img_src($ROOT_URI, 'Drugs', $c[0]);
    if ($got !== $c[1]) { $fail[] = "$name: expected {$c[1]} but got $got"; }
}
if (strpos($placeholder, 'FRZ_PROJECTS') !== false || strpos($placeholder, 'localhost/') === 0) {
    $fail[] = 'ROOT_URI is the old hardcoded address';
}
$src = file_get_contents($admin . '/modal_notes_view.php');
if (strpos($src, 'FRZ_PROJECTS') !== false) { $fail[] = 'modal_notes_view.php still contains the hardcoded FRZ_PROJECTS address'; }

// every stored photo in the demo database
mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if (!$con) { fwrite(STDERR, "FAIL: cannot connect to the demo database\n"); exit(1); }
$n = 0;
$res = mysqli_query($con, "SELECT id, photo FROM notes WHERE photo IS NOT NULL AND photo <> ''");
while ($row = mysqli_fetch_assoc($res)) {
    $n++;
    $url = notes_popup_img_src($ROOT_URI, 'Drugs', $row['photo']);
    $path = $admin . '/Admin/Drugs/' . ltrim(preg_replace('#^(\.\.?/)+#', '', $row['photo']), '/');
    $good = ($url === $placeholder) || is_file($admin . '/Admin/' . substr($url, strlen(rtrim($ROOT_URI, '/') . '/Admin/')));
    if (!$good) { $fail[] = "notes.id {$row['id']} ({$row['photo']}) -> $url does not exist on disk"; }
}
if (isset($tmp)) { @unlink($tmp); }

if ($fail) { echo "FAIL (" . count($fail) . "):\n  - " . implode("\n  - ", $fail) . "\n"; exit(1); }
echo "PASS: " . count($cases) . " URL cases, $n notes.photo values in the demo database all resolve.\n";
exit(0);
