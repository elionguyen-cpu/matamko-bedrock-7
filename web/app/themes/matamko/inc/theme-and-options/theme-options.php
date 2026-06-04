<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('matamko_builder_post_types')) {
    function matamko_builder_post_types(): array
    {
        return ['theme_header', 'theme_footer', 'theme_layout'];
    }
}

if (!function_exists('matamko_builder_post_type_args')) {
    function matamko_builder_post_type_args(string $singular, string $plural): array
    {
        $singular_lower = strtolower($singular);

        return [
            'labels'              => [
                'name'                  => $plural,
                'singular_name'         => $singular,
                'menu_name'             => $plural,
                'name_admin_bar'        => $singular,
                'add_new'               => 'Add ' . $singular,
                'add_new_item'          => 'Add New ' . $singular,
                'new_item'              => 'New ' . $singular,
                'edit_item'             => 'Edit ' . $singular,
                'view_item'             => 'View ' . $singular,
                'all_items'             => $plural,
                'search_items'          => 'Search ' . $plural,
                'parent_item_colon'     => 'Parent ' . $singular . ':',
                'not_found'             => 'No ' . $singular_lower . 's found.',
                'not_found_in_trash'    => 'No ' . $singular_lower . 's found in Trash.',
                'archives'              => $singular . ' Archives',
                'attributes'            => $singular . ' Attributes',
                'insert_into_item'      => 'Insert into ' . $singular_lower,
                'uploaded_to_this_item' => 'Uploaded to this ' . $singular_lower,
                'filter_items_list'     => 'Filter ' . $singular_lower . 's list',
                'items_list_navigation' => $plural . ' list navigation',
                'items_list'            => $plural . ' list',
            ],
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => 'matamko-theme-builder',
            'show_in_admin_bar'   => true,
            'exclude_from_search' => true,
            'publicly_queryable'  => true,
            'query_var'           => false,
            'rewrite'             => false,
            'has_archive'         => false,
            'supports'            => ['title', 'editor'],
            'capability_type'     => 'post',
            'show_in_rest'        => true,
        ];
    }
}

if (!function_exists('matamko_is_elementor_loaded')) {
    function matamko_is_elementor_loaded(): bool
    {
        return did_action('elementor/loaded') > 0 && class_exists('\Elementor\Plugin');
    }
}

if (!function_exists('matamko_is_woocommerce_active')) {
    function matamko_is_woocommerce_active(): bool
    {
        return class_exists('WooCommerce');
    }
}

if (!function_exists('matamko_is_yoast_active')) {
    function matamko_is_yoast_active(): bool
    {
        return defined('WPSEO_VERSION') || class_exists('WPSEO_Options');
    }
}

if (!function_exists('matamko_get_elementor_edited_post_id')) {
    function matamko_get_elementor_edited_post_id(): int
    {
        $keys = ['post', 'post_id', 'editor_post_id', 'elementor-preview', 'preview_id'];

        foreach ($keys as $key) {
            if (!isset($_REQUEST[$key])) {
                continue;
            }

            $raw     = wp_unslash($_REQUEST[$key]);
            $post_id = absint(is_array($raw) ? reset($raw) : $raw);

            if ($post_id > 0 && get_post_type($post_id)) {
                return $post_id;
            }
        }

        return 0;
    }
}

if (!function_exists('matamko_is_elementor_editing_builder_post')) {
    function matamko_is_elementor_editing_builder_post(?string $post_type = null): bool
    {
        $post_id = matamko_get_elementor_edited_post_id();

        if ($post_id <= 0) {
            return false;
        }

        $edited_type = get_post_type($post_id);

        if (!$edited_type || !in_array($edited_type, matamko_builder_post_types(), true)) {
            return false;
        }

        if ($post_type !== null) {
            return $edited_type === $post_type;
        }

        return true;
    }
}

if (!function_exists('matamko_get_active_builder_post_id')) {
    function matamko_get_active_builder_post_id(string $post_type): int
    {
        if (!in_array($post_type, matamko_builder_post_types(), true)) {
            return 0;
        }

        $posts = get_posts([
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'meta_key'               => 'is_active',
            'meta_value'             => '1',
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'suppress_filters'       => false,
        ]);

        return isset($posts[0]) ? absint($posts[0]) : 0;
    }
}

if (!function_exists('matamko_get_elementor_rendered_content')) {
    function matamko_get_elementor_rendered_content(int $post_id): string
    {
        static $rendering = [];

        if ($post_id <= 0 || isset($rendering[$post_id]) || !matamko_is_elementor_loaded()) {
            return '';
        }

        if (get_post_status($post_id) !== 'publish') {
            return '';
        }

        $rendering[$post_id] = true;

        try {
            $html = (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($post_id);
        } catch (Throwable $throwable) {
            $html = '';
        }

        unset($rendering[$post_id]);

        return $html;
    }
}

if (!function_exists('matamko_has_non_empty_rendered_content')) {
    function matamko_has_non_empty_rendered_content(string $html): bool
    {
        return trim($html) !== '';
    }
}

if (!function_exists('matamko_render_elementor_content')) {
    function matamko_render_elementor_content(int $post_id): bool
    {
        $html = matamko_get_elementor_rendered_content($post_id);

        if (!matamko_has_non_empty_rendered_content($html)) {
            return false;
        }

        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        return true;
    }
}

function matamko_theme_setup(): void
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support('menus');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);

    register_nav_menus([
        'primary' => esc_html__('Primary Menu', 'matamko'),
        'footer'  => esc_html__('Footer Menu', 'matamko'),
    ]);
}
add_action('after_setup_theme', 'matamko_theme_setup');

function matamko_enqueue_assets(): void
{
    $css_path = get_template_directory() . '/assets/css/main.css';
    $js_path  = get_template_directory() . '/assets/js/main.js';

    if (file_exists($css_path)) {
        wp_enqueue_style('matamko-main', get_template_directory_uri() . '/assets/css/main.css', [], (string) filemtime($css_path));
    }

    if (file_exists($js_path)) {
        wp_enqueue_script('matamko-main', get_template_directory_uri() . '/assets/js/main.js', [], (string) filemtime($js_path), true);
    }
}
add_action('wp_enqueue_scripts', 'matamko_enqueue_assets');

function matamko_register_theme_builder_menu(): void
{
    add_menu_page(
        esc_html__('Theme Builder', 'matamko'),
        esc_html__('Theme Builder', 'matamko'),
        'edit_posts',
        'matamko-theme-builder',
        'matamko_render_theme_builder_landing_page',
        'dashicons-layout',
        58,
    );
}
add_action('admin_menu', 'matamko_register_theme_builder_menu');

function matamko_render_theme_builder_landing_page(): void
{
    if (!current_user_can('edit_posts')) {
        wp_die(esc_html__('You do not have permission to access this page.', 'matamko'));
    }

    echo '<div class="wrap"><h1>' . esc_html__('Theme Builder', 'matamko') . '</h1>';
    echo '<p>' . esc_html__('Manage MATAMKO structural Elementor templates for headers, footers, and layouts.', 'matamko') . '</p></div>';
}

function matamko_register_settings_page(): void
{
    add_theme_page(
        esc_html__('MATAMKO Settings', 'matamko'),
        esc_html__('Matamko Settings', 'matamko'),
        'manage_options',
        'matamko-settings',
        'matamko_render_settings_page',
    );
}
add_action('admin_menu', 'matamko_register_settings_page');

function matamko_status_bool(bool $value): string
{
    return $value ? esc_html__('Yes', 'matamko') : esc_html__('No', 'matamko');
}

function matamko_builder_post_edit_link(int $post_id): string
{
    if ($post_id <= 0) {
        return esc_html__('None', 'matamko');
    }

    $title = get_the_title($post_id);
    $label = $title !== '' ? $title : sprintf('#%d', $post_id);

    if (!current_user_can('edit_post', $post_id)) {
        return esc_html($label);
    }

    return '<a href="' . esc_url(get_edit_post_link($post_id, 'raw')) . '">' . esc_html($label) . '</a>';
}

function matamko_count_active_builder_posts(string $post_type): int
{
    $query = new WP_Query([
        'post_type'              => $post_type,
        'post_status'            => 'publish',
        'posts_per_page'         => 1,
        'fields'                 => 'ids',
        'meta_key'               => 'is_active',
        'meta_value'             => '1',
        'no_found_rows'          => false,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ]);

    return (int) $query->found_posts;
}

function matamko_render_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to access this page.', 'matamko'));
    }

    $theme     = wp_get_theme();
    $supported = (array) get_option('elementor_cpt_support', []);
    $required  = matamko_builder_post_types();
    $missing   = array_diff($required, $supported);

    $rows = [
        'Theme'                         => $theme->get('Name') . ' ' . $theme->get('Version'),
        'Active stylesheet'             => get_stylesheet(),
        'WP_DEFAULT_THEME'              => defined('WP_DEFAULT_THEME') ? (string) WP_DEFAULT_THEME : 'Not defined',
        'Elementor'                     => matamko_status_bool(matamko_is_elementor_loaded()),
        'Elementor builder CPT support' => empty($missing) ? 'Configured' : 'Missing: ' . implode(', ', $missing),
        'Yoast SEO builder exclusion'   => matamko_is_yoast_active() ? 'Active when Yoast is loaded' : 'Yoast inactive',
        'WooCommerce'                   => matamko_status_bool(matamko_is_woocommerce_active()),
        'Active header'                 => matamko_builder_post_edit_link(matamko_get_active_builder_post_id('theme_header')),
        'Active footer'                 => matamko_builder_post_edit_link(matamko_get_active_builder_post_id('theme_footer')),
        'Active layouts'                => (string) matamko_count_active_builder_posts('theme_layout'),
    ];

    echo '<div class="wrap">';
    echo '<h1>' . esc_html__('MATAMKO Settings', 'matamko') . '</h1>';
    echo '<p>' . esc_html__('Theme integration status for Bedrock, Elementor, Yoast SEO, and MATAMKO Builder content.', 'matamko') . '</p>';
    echo '<table class="widefat striped"><tbody>';

    foreach ($rows as $label => $value) {
        echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . wp_kses_post($value) . '</td></tr>';
    }

    echo '</tbody></table>';
    echo '<h2>' . esc_html__('Bedrock integration', 'matamko') . '</h2>';
    echo '<p><code>' . esc_html('WP_DEFAULT_THEME=matamko') . '</code></p>';
    echo '<p><code>' . esc_html("Config::define('WP_DEFAULT_THEME', env('WP_DEFAULT_THEME') ?: 'matamko');") . '</code></p>';
    echo '</div>';
}

function matamko_ensure_elementor_cpt_support(): void
{
    if (!is_admin() || !current_user_can('manage_options')) {
        return;
    }

    $supported = get_option('elementor_cpt_support', ['page', 'post']);
    $supported = is_array($supported) ? array_map('sanitize_key', $supported) : ['page', 'post'];
    $merged    = array_values(array_unique(array_merge($supported, matamko_builder_post_types())));

    sort($supported);
    $compare = $merged;
    sort($compare);

    if ($supported !== $compare) {
        update_option('elementor_cpt_support', $merged);
    }
}
add_action('admin_init', 'matamko_ensure_elementor_cpt_support');

function matamko_is_builder_singular_request(): bool
{
    return is_singular(matamko_builder_post_types());
}

function matamko_disable_yoast_for_builder_admin(): void
{
    if (!matamko_is_yoast_active()) {
        return;
    }

    foreach (matamko_builder_post_types() as $post_type) {
        remove_meta_box('wpseo_meta', $post_type, 'normal');
        remove_meta_box('wpseo_meta', $post_type, 'advanced');
    }
}
add_action('add_meta_boxes', 'matamko_disable_yoast_for_builder_admin', 99);

function matamko_yoast_metabox_post_types(array $post_types): array
{
    return array_values(array_diff($post_types, matamko_builder_post_types()));
}

function matamko_yoast_exclude_builder_post_type(bool $excluded, string $post_type): bool
{
    if (in_array($post_type, matamko_builder_post_types(), true)) {
        return true;
    }

    return $excluded;
}

function matamko_yoast_robots_noindex_builder(array $robots): array
{
    if (matamko_is_builder_singular_request()) {
        $robots['index']  = 'noindex';
        $robots['follow'] = 'follow';
    }

    return $robots;
}

function matamko_yoast_schema_builder(array $graph): array
{
    if (matamko_is_builder_singular_request()) {
        return [];
    }

    return $graph;
}

function matamko_yoast_disable_analysis_for_builders($enabled)
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;

    if ($screen && in_array((string) $screen->post_type, matamko_builder_post_types(), true)) {
        return false;
    }

    return $enabled;
}

function matamko_register_yoast_exclusion_filters(): void
{
    if (!matamko_is_yoast_active()) {
        return;
    }

    add_filter('wpseo_accessible_post_types', 'matamko_yoast_metabox_post_types');
    add_filter('wpseo_sitemap_exclude_post_type', 'matamko_yoast_exclude_builder_post_type', 10, 2);
    add_filter('wpseo_robots_array', 'matamko_yoast_robots_noindex_builder');
    add_filter('wpseo_schema_graph', 'matamko_yoast_schema_builder');
    add_filter('wpseo_use_page_analysis', 'matamko_yoast_disable_analysis_for_builders');
}
add_action('after_setup_theme', 'matamko_register_yoast_exclusion_filters', 20);
