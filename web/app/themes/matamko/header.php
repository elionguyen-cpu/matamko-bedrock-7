<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="matamko-skip-link" href="#primary"><?php esc_html_e('Skip to content', 'matamko'); ?></a>
<?php
if (!matamko_render_global_header()) :
    ?>
    <header class="matamko-site-header" role="banner">
        <div class="matamko-container">
            <a class="matamko-brand" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
                <span class="matamko-brand-mark" aria-hidden="true">M</span>
                <span><?php echo esc_html(get_bloginfo('name')); ?></span>
            </a>
            <nav class="matamko-nav" aria-label="<?php esc_attr_e('Primary menu', 'matamko'); ?>">
                <?php
                wp_nav_menu([
                    'theme_location' => 'primary',
                    'container'      => false,
                    'fallback_cb'    => false,
                    'depth'          => 2,
                ]);
    ?>
            </nav>
        </div>
    </header>
    <?php
endif;
