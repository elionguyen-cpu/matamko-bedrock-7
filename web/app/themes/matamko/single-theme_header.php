<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<main id="primary" class="matamko-main matamko-builder-preview">
    <?php
    while (have_posts()) :
        the_post();
        the_content();
    endwhile;
?>
</main>

<?php
get_footer();
