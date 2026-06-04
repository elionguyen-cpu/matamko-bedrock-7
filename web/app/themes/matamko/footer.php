<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (!matamko_render_global_footer()) :
    ?>
    <footer class="matamko-site-footer" role="contentinfo">
        <div class="matamko-container">
            <p>&copy; <?php echo esc_html((string) gmdate('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?></p>
            <nav class="matamko-nav" aria-label="<?php esc_attr_e('Footer menu', 'matamko'); ?>">
                <?php
                wp_nav_menu([
                    'theme_location' => 'footer',
                    'container'      => false,
                    'fallback_cb'    => false,
                    'depth'          => 1,
                ]);
    ?>
            </nav>
        </div>
    </footer>
    <?php
endif;

wp_footer();
?>
</body>
</html>
