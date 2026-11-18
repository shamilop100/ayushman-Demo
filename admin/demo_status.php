<?php
/*
 * /demo-status : shows what this demo is connected to. Never prints the password.
 * Served by router.php only (direct access to this file is not blocked but harmless).
 */
require_once __DIR__ . '/env.php';   // dies unless DB_NAME is exactly ayushman_demo

$envFile = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
$rows = array(
    'Configured DB name' => DB,
    'Configured DB host' => HOST,
    'Configured DB user' => USER,
    '.env source'        => $envFile ? $envFile : '(not found)',
    'App URL'            => demo_env('APP_URL', '(unset)'),
    'Anthropic API key'  => demo_env('ANTHROPIC_API_KEY') !== '' ? 'set (hidden)' : 'not set',
);

$connected = false;
$prodVisible = false;
$serverDb = $visible = $version = $error = '';
mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if ($con) {
    $connected = true;
    $r = mysqli_query($con, 'SELECT DATABASE(), VERSION()');
    if ($r) { list($serverDb, $version) = mysqli_fetch_row($r); }
    $dbs = array();
    $r = mysqli_query($con, 'SHOW DATABASES');
    if ($r) { while ($row = mysqli_fetch_row($r)) { $dbs[] = $row[0]; } }
    $visible = implode(', ', $dbs);
    $prodVisible = in_array('ayushman', $dbs, true); // production DB name
    mysqli_close($con);
} else {
    $error = mysqli_connect_error();
}

function demo_status_h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Demo status</title>
<style>
 body{font:14px/1.5 Arial,sans-serif;margin:40px auto;max-width:760px;padding:0 16px;color:#222}
 h1{font-size:20px;color:#2e7d32} table{border-collapse:collapse;width:100%}
 td{border-bottom:1px solid #ddd;padding:6px 8px;vertical-align:top} td:first-child{width:240px;font-weight:bold;color:#555}
 .ok{color:#2e7d32;font-weight:bold} .bad{color:#b71c1c;font-weight:bold}
</style>
</head>
<body>
<h1>Ayushman DEMO - isolation status</h1>
<table>
<?php foreach ($rows as $k => $v): ?>
 <tr><td><?php echo demo_status_h($k); ?></td><td><?php echo demo_status_h($v); ?></td></tr>
<?php endforeach; ?>
 <tr><td>Connection</td><td><?php echo $connected ? '<span class="ok">connected</span>' : '<span class="bad">failed</span> ' . demo_status_h($error); ?></td></tr>
<?php if ($connected): ?>
 <tr><td>Server says DATABASE()</td><td><?php echo demo_status_h($serverDb); ?> <?php echo $serverDb === 'ayushman_demo' ? '<span class="ok">OK</span>' : '<span class="bad">UNEXPECTED</span>'; ?></td></tr>
 <tr><td>MySQL version</td><td><?php echo demo_status_h($version); ?></td></tr>
 <tr><td>Databases visible to demo user</td><td><?php echo demo_status_h($visible); ?></td></tr>
 <tr><td>Production DB `ayushman` visible?</td><td><?php echo $prodVisible ? '<span class="bad">YES - isolation broken</span>' : '<span class="ok">no</span>'; ?></td></tr>
<?php endif; ?>
</table>
<p>The password is never shown on this page.</p>
</body>
</html>
