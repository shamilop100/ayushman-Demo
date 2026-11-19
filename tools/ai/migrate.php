<?php
/*
 * Apply ai_import.sql to the existing demo database (no reset, no root password: runs as the demo user).
 * Idempotent. setup.ps1 runs the same file when it (re)creates the demo database.
 *
 * Run from the demo folder:   tools\php\php.exe tools\ai\migrate.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}
require_once dirname(__DIR__, 2) . '/admin/env.php';   // dies unless DB_NAME is exactly ayushman_demo

$file = dirname(__DIR__, 2) . '/ai_import.sql';
$sql = file_get_contents($file);
if ($sql === false) {
    fwrite(STDERR, "migrate: cannot read $file\n");
    exit(1);
}

mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if (!$con) {
    fwrite(STDERR, 'migrate: cannot connect to the demo database (mysqli error ' . mysqli_connect_errno() . ")\n");
    exit(1);
}
$con->set_charset('utf8mb4');

$ok = $con->multi_query($sql);
while ($ok) {
    if ($result = $con->store_result()) {
        $result->free();
    }
    if (!$con->more_results()) {
        break;
    }
    $ok = $con->next_result();
}
if ($con->errno) {
    fwrite(STDERR, 'migrate: ai_import.sql failed: ' . $con->error . "\n");
    exit(1);
}
echo "ai_import.sql applied to the demo database.\n";
exit(0);
