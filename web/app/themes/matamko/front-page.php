<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<main id="primary" class="matamko-main">
    <div class="matamko-container">
        <?php if (have_posts()) : ?>
            <?php while (have_posts()) : ?>
                <?php the_post(); ?>
                <article id="post-<?php the_ID(); ?>" <?php post_class('matamko-entry'); ?>>
                    <h1 class="matamko-entry-title"><?php the_title(); ?></h1>
                    <div class="matamko-entry-content">
                        <?php the_content(); ?>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else : ?>
            <p><?php esc_html_e('No content found.', 'matamko'); ?></p>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();
