<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$layout_id   = isset($GLOBALS['matamko_active_layout_id']) ? absint($GLOBALS['matamko_active_layout_id']) : 0;
$layout_html = isset($GLOBALS['matamko_active_layout_html']) ? (string) $GLOBALS['matamko_active_layout_html'] : '';

get_header();
?>

<main id="primary" class="matamko-main matamko-layout-main">
    <?php
    if ($layout_id > 0 && matamko_has_non_empty_rendered_content($layout_html)) {
        echo $layout_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
?>
</main>

<?php
get_footer();
