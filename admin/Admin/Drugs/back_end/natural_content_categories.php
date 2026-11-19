<?php
/*
 * Category suggestions for the Natural Content add/edit modals (<datalist id="category_nc">).
 *
 * Every distinct category already saved in drug___natural_content, cleaned up:
 *  - tabs / line breaks become spaces, then TRIM strips the ends, so "\tProteins"
 *    and "Flavonoids\t" collapse into "Proteins" and "Flavonoids";
 *  - empty / NULL categories are dropped;
 *  - DISTINCT uses the column's case-insensitive collation, so "glycoside" and
 *    "Glycoside" appear once;
 *  - sorted alphabetically.
 *
 * Used by Natural_contents/modal_natural_content.php and
 * Natural_contents/ajax_for_modalEdit_natural_contentDetailes.php, and checked by
 * tests/check_natural_content_categories.php.
 */
if (!function_exists('natural_content_categories')) {
    function natural_content_categories($con)
    {
        $sql = "SELECT DISTINCT TRIM(REPLACE(REPLACE(REPLACE(category, '\\t', ' '), '\\r', ' '), '\\n', ' ')) AS category
                FROM drug___natural_content
                WHERE TRIM(REPLACE(REPLACE(REPLACE(category, '\\t', ' '), '\\r', ' '), '\\n', ' ')) <> ''
                ORDER BY 1";
        $categories = array();
        $result = mysqli_query($con, $sql);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $categories[] = $row['category'];
            }
        }
        return $categories;
    }
}
