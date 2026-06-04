<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

function matamko_register_header_post_type(): void
{
    register_post_type('theme_header', matamko_builder_post_type_args('Header', 'Headers'));
}
add_action('init', 'matamko_register_header_post_type');

function matamko_header_meta_box(): void
{
    add_meta_box('matamko_header_settings', esc_html__('Header Settings', 'matamko'), 'matamko_render_header_meta_box', 'theme_header', 'side', 'high');
}
add_action('add_meta_boxes_theme_header', 'matamko_header_meta_box');

function matamko_render_header_meta_box(WP_Post $post): void
{
    wp_nonce_field('matamko_save_header_meta', 'matamko_header_nonce');
    $active = get_post_meta($post->ID, 'is_active', true) === '1';

    echo '<p><label><input type="checkbox" name="matamko_header_is_active" value="1" ' . checked($active, true, false) . '> ';
    echo esc_html__('Use as the active global header', 'matamko') . '</label></p>';
}

function matamko_save_header_meta(int $post_id): void
{
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }

    if (!isset($_POST['matamko_header_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['matamko_header_nonce'])), 'matamko_save_header_meta')) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $is_active = isset($_POST['matamko_header_is_active']) ? '1' : '0';
    update_post_meta($post_id, 'is_active', $is_active);

    if ($is_active !== '1') {
        return;
    }

    $headers = get_posts([
        'post_type'              => 'theme_header',
        'post_status'            => 'any',
        'posts_per_page'         => -1,
        'fields'                 => 'ids',
        'post__not_in'           => [$post_id],
        'meta_key'               => 'is_active',
        'meta_value'             => '1',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ]);

    foreach ($headers as $header_id) {
        update_post_meta((int) $header_id, 'is_active', '0');
    }
}
add_action('save_post_theme_header', 'matamko_save_header_meta');

function matamko_header_columns(array $columns): array
{
    $columns['matamko_active'] = esc_html__('Active', 'matamko');

    return $columns;
}
add_filter('manage_theme_header_posts_columns', 'matamko_header_columns');

function matamko_header_column_content(string $column, int $post_id): void
{
    if ($column === 'matamko_active') {
        echo get_post_meta($post_id, 'is_active', true) === '1' ? esc_html__('Yes', 'matamko') : esc_html__('No', 'matamko');
    }
}
add_action('manage_theme_header_posts_custom_column', 'matamko_header_column_content', 10, 2);

function matamko_render_global_header(): bool
{
    static $rendering = false;

    if ($rendering || matamko_is_elementor_editing_builder_post()) {
        return true;
    }

    $post_id = matamko_get_active_builder_post_id('theme_header');

    if ($post_id <= 0 || !matamko_is_elementor_loaded()) {
        return false;
    }

    $rendering = true;
    $rendered  = matamko_render_elementor_content($post_id);
    $rendering = false;

    return $rendered;
}
