<?php
/*
 * Regression check: Natural Content "Category" suggestions (Drugs > Natural Content
 * add/edit modals, <datalist id="category_nc">).
 *
 * Runs the same function the modals use against the demo database and fails if:
 *  - any expected category is missing,
 *  - a category appears twice (ignoring case),
 *  - a category is empty or has leading/trailing whitespace (tabs included),
 *  - the list is not sorted,
 *  - an expected category has no row with a 'NATURAL CONTENT' note
 *    (the drug page INNER JOINs notes, so such a row would be invisible).
 *
 * Run from the demo folder:
 *     tools\php\php.exe tests\check_natural_content_categories.php
 * Exit code 0 = pass, 1 = fail. Read-only: it only runs SELECTs.
 */

require_once __DIR__ . '/../admin/env.php';   // dies unless DB_NAME is exactly ayushman_demo
require_once __DIR__ . '/../admin/Admin/Drugs/back_end/natural_content_categories.php';

$expected = array(
    'Proteins', 'Aldehydes', 'Alkaloid', 'Alkaloids', 'Anthocyanins', 'Anthraquinone',
    'Benzodioxoles', 'Carbohydrates', 'Coumarins', 'Essential oil', 'Fat', 'Fats and oils',
    'Fatty acids', 'Flavan-3-ols', 'flavone glycosides', 'Flavonoid', 'Flavonoids',
    'Flavonols', 'Glycoside', 'Iridoid', 'Isoflavones', 'Lectin', 'Lignan glycosides',
    'Micro Nutrients', 'Mono terpenes', 'Naphtho hydroquinone', 'Phenolic acid',
    'Phenolic acids', 'Phenolic Compounds', 'Poly phenol', 'Protein', 'Saponin',
    'Sesqui terpenes', 'Sterols', 'Tannins', 'Terpenes', 'Terpenoids', 'Triterpenoid',
    'Vitamins',
);

mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect(HOST, USER, PASS, DB);
if (!$con) {
    fwrite(STDERR, "FAIL: cannot connect to the demo database (is MySQL running?)\n");
    exit(1);
}
mysqli_set_charset($con, 'utf8mb4');

$failures = array();
$actual = natural_content_categories($con);
$actualLower = array_map('mb_strtolower', $actual);

// 1) every expected category is offered (the column collation is case-insensitive,
//    so an existing "glycoside" row legitimately stands in for "Glycoside")
foreach ($expected as $cat) {
    if (!in_array(mb_strtolower($cat), $actualLower, true)) {
        $failures[] = "missing category: $cat";
    }
}

// 2) no duplicates, ignoring case
foreach (array_count_values($actualLower) as $cat => $n) {
    if ($n > 1) {
        $failures[] = "duplicate category ($n times): $cat";
    }
}

// 3) no empty values, no stray whitespace
foreach ($actual as $cat) {
    if ($cat === '' || $cat !== trim($cat)) {
        $failures[] = 'empty or untrimmed category: ' . json_encode($cat);
    }
}

// 4) sorted (case-insensitive, like the collation)
$sorted = $actual;
usort($sorted, 'strcasecmp');
if (array_map('mb_strtolower', $sorted) !== $actualLower) {
    $failures[] = 'categories are not sorted alphabetically';
}

// 5) each expected category has at least one row that shows on a drug page
$stmt = $con->prepare(
    "SELECT COUNT(*) FROM drug___natural_content nc
     JOIN notes n ON n.ref_id = nc.id
      AND n.ref_tableName = 'drug___natural_content' AND n.context = 'NATURAL CONTENT'
     WHERE TRIM(REPLACE(REPLACE(REPLACE(nc.category, '\\t', ' '), '\\r', ' '), '\\n', ' ')) = ?"
);
foreach ($expected as $cat) {
    $stmt->bind_param('s', $cat);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->free_result();
    if ((int) $count === 0) {
        $failures[] = "no visible row (with a NATURAL CONTENT note) for category: $cat";
    }
}

echo 'Category suggestions (' . count($actual) . '): ' . implode(', ', $actual) . "\n";
if ($failures) {
    echo "\nFAIL (" . count($failures) . "):\n  - " . implode("\n  - ", $failures) . "\n";
    exit(1);
}
echo "\nPASS: all " . count($expected) . " expected categories offered, no duplicates.\n";
exit(0);
