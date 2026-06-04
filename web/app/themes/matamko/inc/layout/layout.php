<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

function matamko_register_layout_post_type(): void
{
    register_post_type('theme_layout', matamko_builder_post_type_args('Layout', 'Layouts'));
}
add_action('init', 'matamko_register_layout_post_type');

function matamko_layout_location_types(): array
{
    $locations = [
        'home'       => esc_html__('Front page', 'matamko'),
        'blog'       => esc_html__('Blog index', 'matamko'),
        'single_post' => esc_html__('Single post', 'matamko'),
        'single_cpt' => esc_html__('Single custom post type', 'matamko'),
        'category'   => esc_html__('Category', 'matamko'),
        'taxonomy'   => esc_html__('Taxonomy term', 'matamko'),
        'archive'    => esc_html__('Archive', 'matamko'),
        'search'     => esc_html__('Search', 'matamko'),
        '404'        => esc_html__('404', 'matamko'),
    ];

    if (matamko_is_woocommerce_active()) {
        $locations += [
            'woocommerce_shop'             => esc_html__('WooCommerce shop', 'matamko'),
            'woocommerce_product'          => esc_html__('WooCommerce product', 'matamko'),
            'woocommerce_product_category' => esc_html__('WooCommerce product category', 'matamko'),
            'woocommerce_product_tag'      => esc_html__('WooCommerce product tag', 'matamko'),
            'woocommerce_cart'             => esc_html__('WooCommerce cart', 'matamko'),
            'woocommerce_checkout'         => esc_html__('WooCommerce checkout', 'matamko'),
            'woocommerce_account'          => esc_html__('WooCommerce account', 'matamko'),
            'woocommerce_thankyou'         => esc_html__('WooCommerce thank you', 'matamko'),
        ];
    }

    return $locations;
}

function matamko_layout_public_post_type_options(): array
{
    $post_types = get_post_types(['public' => true], 'objects');
    $excluded   = array_merge(['post', 'page', 'attachment'], matamko_builder_post_types());
    $options    = [];

    foreach ($post_types as $post_type => $object) {
        if (in_array($post_type, $excluded, true)) {
            continue;
        }

        if ($post_type === 'product' && !matamko_is_woocommerce_active()) {
            continue;
        }

        $options[$post_type] = $object->labels->singular_name ?: $object->label;
    }

    return $options;
}

function matamko_layout_public_taxonomy_options(): array
{
    $taxonomies = get_taxonomies(['public' => true], 'objects');
    $excluded   = ['category', 'post_tag', 'nav_menu', 'link_category', 'post_format'];
    $options    = [];

    foreach ($taxonomies as $taxonomy => $object) {
        if (in_array($taxonomy, $excluded, true)) {
            continue;
        }

        if (in_array($taxonomy, ['product_cat', 'product_tag'], true) && !matamko_is_woocommerce_active()) {
            continue;
        }

        $options[$taxonomy] = $object->labels->singular_name ?: $object->label;
    }

    return $options;
}

function matamko_layout_default_target_type(string $location_type): string
{
    if ($location_type === 'single_post') {
        return 'post';
    }

    if ($location_type === 'category') {
        return 'category';
    }

    if ($location_type === 'woocommerce_product') {
        return 'product';
    }

    if ($location_type === 'woocommerce_product_category') {
        return 'product_cat';
    }

    if ($location_type === 'woocommerce_product_tag') {
        return 'product_tag';
    }

    if ($location_type === 'single_cpt') {
        $options = matamko_layout_public_post_type_options();

        return $options === [] ? 'wildcard' : (string) array_key_first($options);
    }

    if ($location_type === 'taxonomy') {
        $options = matamko_layout_public_taxonomy_options();

        return $options === [] ? 'wildcard' : (string) array_key_first($options);
    }

    return 'wildcard';
}

function matamko_layout_allowed_target_types(string $location_type): array
{
    if ($location_type === 'single_post') {
        return ['post' => esc_html__('Posts', 'matamko')];
    }

    if ($location_type === 'single_cpt') {
        $options = matamko_layout_public_post_type_options();

        return $options === [] ? ['wildcard' => esc_html__('All public custom post types', 'matamko')] : $options;
    }

    if ($location_type === 'category') {
        return ['category' => esc_html__('Categories', 'matamko')];
    }

    if ($location_type === 'taxonomy') {
        $options = matamko_layout_public_taxonomy_options();

        return $options === [] ? ['wildcard' => esc_html__('All public taxonomies', 'matamko')] : $options;
    }

    if (matamko_is_woocommerce_active()) {
        if ($location_type === 'woocommerce_product') {
            return ['product' => esc_html__('Products', 'matamko')];
        }

        if ($location_type === 'woocommerce_product_category') {
            return ['product_cat' => esc_html__('Product categories', 'matamko')];
        }

        if ($location_type === 'woocommerce_product_tag') {
            return ['product_tag' => esc_html__('Product tags', 'matamko')];
        }
    }

    return ['wildcard' => esc_html__('All matching content', 'matamko')];
}

function matamko_layout_object_options(string $location_type, string $target_type): array
{
    if (in_array($location_type, ['single_post', 'single_cpt', 'woocommerce_product'], true)) {
        $post_type = $location_type === 'single_post' ? 'post' : $target_type;

        if ($post_type === 'product' && !matamko_is_woocommerce_active()) {
            return [];
        }

        if (!post_type_exists($post_type)) {
            return [];
        }

        $posts   = get_posts([
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'orderby'                => 'title',
            'order'                  => 'ASC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);
        $options = [];

        foreach ($posts as $post) {
            $options[(int) $post->ID] = get_the_title($post);
        }

        return $options;
    }

    if (in_array($location_type, ['category', 'taxonomy', 'woocommerce_product_category', 'woocommerce_product_tag'], true)) {
        $taxonomy = $location_type === 'category' ? 'category' : $target_type;

        if (in_array($taxonomy, ['product_cat', 'product_tag'], true) && !matamko_is_woocommerce_active()) {
            return [];
        }

        if (!taxonomy_exists($taxonomy)) {
            return [];
        }

        $terms = get_terms([
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
            'number'     => 100,
        ]);

        if (is_wp_error($terms)) {
            return [];
        }

        $options = [];

        foreach ($terms as $term) {
            $options[(int) $term->term_id] = $term->name;
        }

        return $options;
    }

    return [];
}

function matamko_layout_meta_box(): void
{
    add_meta_box('matamko_layout_settings', esc_html__('Layout Settings', 'matamko'), 'matamko_render_layout_meta_box', 'theme_layout', 'normal', 'high');
}
add_action('add_meta_boxes_theme_layout', 'matamko_layout_meta_box');

function matamko_render_layout_meta_box(WP_Post $post): void
{
    wp_nonce_field('matamko_save_layout_meta', 'matamko_layout_nonce');

    $location_type = (string) get_post_meta($post->ID, 'location_type', true);
    $target_type   = (string) get_post_meta($post->ID, 'target_type', true);
    $object_ids    = (array) get_post_meta($post->ID, 'object_ids', true);
    $priority      = (int) get_post_meta($post->ID, 'priority', true);
    $is_active     = get_post_meta($post->ID, 'is_active', true) === '1';

    if ($location_type === '') {
        $location_type = 'home';
    }

    if ($target_type === '') {
        $target_type = matamko_layout_default_target_type($location_type);
    }

    $allowed_targets = matamko_layout_allowed_target_types($location_type);

    if (!isset($allowed_targets[$target_type])) {
        $target_type = matamko_layout_default_target_type($location_type);
    }

    $object_options = matamko_layout_object_options($location_type, $target_type);

    echo '<table class="form-table" role="presentation"><tbody>';
    echo '<tr><th scope="row"><label for="matamko_location_type">' . esc_html__('Location type', 'matamko') . '</label></th><td>';
    echo '<select id="matamko_location_type" name="matamko_location_type">';
    foreach (matamko_layout_location_types() as $value => $label) {
        echo '<option value="' . esc_attr($value) . '" ' . selected($location_type, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></td></tr>';

    echo '<tr><th scope="row"><label for="matamko_target_type">' . esc_html__('Target type', 'matamko') . '</label></th><td>';
    echo '<select id="matamko_target_type" name="matamko_target_type">';
    foreach ($allowed_targets as $value => $label) {
        echo '<option value="' . esc_attr($value) . '" ' . selected($target_type, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
    echo '<p class="description">' . esc_html__('Change the location type and update the post to refresh the available selector choices.', 'matamko') . '</p>';
    echo '</td></tr>';

    echo '<tr><th scope="row"><label for="matamko_object_ids">' . esc_html__('Object IDs', 'matamko') . '</label></th><td>';
    if ($object_options !== []) {
        echo '<select id="matamko_object_ids" name="matamko_object_ids[]" multiple size="8" style="min-width: 280px;">';
        foreach ($object_options as $value => $label) {
            echo '<option value="' . esc_attr((string) $value) . '" ' . selected(in_array((int) $value, array_map('absint', $object_ids), true), true, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__('Select specific objects, or leave empty to target all matching content.', 'matamko') . '</p>';
    } else {
        echo '<p>' . esc_html__('No object selector is needed for this location. The layout will target all matching content.', 'matamko') . '</p>';
    }
    echo '</td></tr>';

    echo '<tr><th scope="row"><label for="matamko_priority">' . esc_html__('Priority', 'matamko') . '</label></th><td>';
    echo '<input id="matamko_priority" type="number" name="matamko_priority" value="' . esc_attr((string) $priority) . '">';
    echo '</td></tr>';

    echo '<tr><th scope="row">' . esc_html__('Active', 'matamko') . '</th><td>';
    echo '<label><input type="checkbox" name="matamko_layout_is_active" value="1" ' . checked($is_active, true, false) . '> ' . esc_html__('Use this layout when it matches', 'matamko') . '</label>';
    echo '</td></tr>';
    echo '</tbody></table>';
}

function matamko_sanitize_object_ids($value): array
{
    $raw_ids = is_array($value) ? $value : explode(',', (string) $value);
    $ids     = [];

    foreach ($raw_ids as $raw_id) {
        $id = absint($raw_id);
        if ($id > 0) {
            $ids[] = $id;
        }
    }

    $ids = array_values(array_unique($ids));
    sort($ids);

    return $ids;
}

function matamko_layout_target_identity(int $post_id): string
{
    $object_ids = matamko_sanitize_object_ids(get_post_meta($post_id, 'object_ids', true));

    return implode('|', [
        (string) get_post_meta($post_id, 'location_type', true),
        (string) get_post_meta($post_id, 'target_type', true),
        implode(',', $object_ids),
    ]);
}

function matamko_save_layout_meta(int $post_id): void
{
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }

    if (!isset($_POST['matamko_layout_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['matamko_layout_nonce'])), 'matamko_save_layout_meta')) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $locations     = matamko_layout_location_types();
    $location_type = isset($_POST['matamko_location_type']) ? sanitize_key(wp_unslash($_POST['matamko_location_type'])) : 'home';
    $target_type   = isset($_POST['matamko_target_type']) ? sanitize_key(wp_unslash($_POST['matamko_target_type'])) : 'wildcard';
    $object_ids    = isset($_POST['matamko_object_ids']) ? matamko_sanitize_object_ids(wp_unslash($_POST['matamko_object_ids'])) : [];
    $priority      = isset($_POST['matamko_priority']) ? (int) sanitize_text_field(wp_unslash($_POST['matamko_priority'])) : 0;
    $is_active     = isset($_POST['matamko_layout_is_active']) ? '1' : '0';

    if (!isset($locations[$location_type])) {
        $location_type = 'home';
    }

    $allowed_targets = matamko_layout_allowed_target_types($location_type);

    if (!isset($allowed_targets[$target_type])) {
        $target_type = matamko_layout_default_target_type($location_type);
    }

    if (matamko_layout_object_options($location_type, $target_type) === []) {
        $object_ids = [];
    }

    update_post_meta($post_id, 'location_type', $location_type);
    update_post_meta($post_id, 'target_type', $target_type);
    update_post_meta($post_id, 'object_ids', $object_ids);
    update_post_meta($post_id, 'priority', $priority);
    update_post_meta($post_id, 'is_active', $is_active);

    if ($is_active !== '1') {
        return;
    }

    $identity = matamko_layout_target_identity($post_id);
    $layouts  = get_posts([
        'post_type'              => 'theme_layout',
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

    foreach ($layouts as $layout_id) {
        if (matamko_layout_target_identity((int) $layout_id) === $identity) {
            update_post_meta((int) $layout_id, 'is_active', '0');
        }
    }
}
add_action('save_post_theme_layout', 'matamko_save_layout_meta');

function matamko_layout_columns(array $columns): array
{
    $columns['matamko_location'] = esc_html__('Location', 'matamko');
    $columns['matamko_active']   = esc_html__('Active', 'matamko');
    $columns['matamko_priority'] = esc_html__('Priority', 'matamko');

    return $columns;
}
add_filter('manage_theme_layout_posts_columns', 'matamko_layout_columns');

function matamko_layout_column_content(string $column, int $post_id): void
{
    if ($column === 'matamko_location') {
        echo esc_html((string) get_post_meta($post_id, 'location_type', true));
    }

    if ($column === 'matamko_active') {
        echo get_post_meta($post_id, 'is_active', true) === '1' ? esc_html__('Yes', 'matamko') : esc_html__('No', 'matamko');
    }

    if ($column === 'matamko_priority') {
        echo esc_html((string) (int) get_post_meta($post_id, 'priority', true));
    }
}
add_action('manage_theme_layout_posts_custom_column', 'matamko_layout_column_content', 10, 2);

function matamko_get_current_location(): array
{
    $location = [
        'location_type' => '',
        'object_id'     => 0,
        'post_type'     => '',
        'taxonomy'      => '',
    ];

    if (matamko_is_woocommerce_active()) {
        if (function_exists('is_order_received_page') && is_order_received_page()) {
            $location['location_type'] = 'woocommerce_thankyou';
            return $location;
        }
        if (function_exists('is_cart') && is_cart()) {
            $location['location_type'] = 'woocommerce_cart';
            return $location;
        }
        if (function_exists('is_checkout') && is_checkout()) {
            $location['location_type'] = 'woocommerce_checkout';
            return $location;
        }
        if (function_exists('is_account_page') && is_account_page()) {
            $location['location_type'] = 'woocommerce_account';
            return $location;
        }
        if (function_exists('is_product') && is_product()) {
            $location['location_type'] = 'woocommerce_product';
            $location['object_id']     = (int) get_queried_object_id();
            $location['post_type']     = 'product';
            return $location;
        }
        if (function_exists('is_product_category') && is_product_category()) {
            $location['location_type'] = 'woocommerce_product_category';
            $location['object_id']     = (int) get_queried_object_id();
            $location['taxonomy']      = 'product_cat';
            return $location;
        }
        if (function_exists('is_product_tag') && is_product_tag()) {
            $location['location_type'] = 'woocommerce_product_tag';
            $location['object_id']     = (int) get_queried_object_id();
            $location['taxonomy']      = 'product_tag';
            return $location;
        }
        if (function_exists('is_shop') && is_shop()) {
            $location['location_type'] = 'woocommerce_shop';
            $location['object_id']     = (int) wc_get_page_id('shop');
            return $location;
        }
    }

    if (is_front_page()) {
        $location['location_type'] = 'home';
        $location['object_id']     = (int) get_queried_object_id();
    } elseif (is_home()) {
        $location['location_type'] = 'blog';
        $location['object_id']     = (int) get_option('page_for_posts');
    } elseif (is_singular('post')) {
        $location['location_type'] = 'single_post';
        $location['object_id']     = (int) get_queried_object_id();
        $location['post_type']     = 'post';
    } elseif (is_singular()) {
        $location['location_type'] = 'single_cpt';
        $location['object_id']     = (int) get_queried_object_id();
        $location['post_type']     = (string) get_post_type($location['object_id']);
    } elseif (is_category()) {
        $location['location_type'] = 'category';
        $location['object_id']     = (int) get_queried_object_id();
        $location['taxonomy']      = 'category';
    } elseif (is_tax()) {
        $term = get_queried_object();
        $location['location_type'] = 'taxonomy';
        $location['object_id']     = (int) get_queried_object_id();
        $location['taxonomy']      = $term instanceof WP_Term ? $term->taxonomy : '';
    } elseif (is_search()) {
        $location['location_type'] = 'search';
    } elseif (is_404()) {
        $location['location_type'] = '404';
    } elseif (is_archive()) {
        $location['location_type'] = 'archive';
        $location['object_id']     = (int) get_queried_object_id();
    }

    return $location;
}

function matamko_layout_matches_location(int $layout_id, array $location): int
{
    if ((string) get_post_meta($layout_id, 'location_type', true) !== $location['location_type']) {
        return 0;
    }

    $target_type = (string) get_post_meta($layout_id, 'target_type', true);
    $current_target = '';

    if (in_array($location['location_type'], ['single_post', 'single_cpt', 'woocommerce_product'], true)) {
        $current_target = (string) $location['post_type'];
    } elseif (in_array($location['location_type'], ['category', 'taxonomy', 'woocommerce_product_category', 'woocommerce_product_tag'], true)) {
        $current_target = (string) $location['taxonomy'];
    } else {
        $current_target = 'wildcard';
    }

    if ($target_type !== '' && $target_type !== 'wildcard' && $target_type !== $current_target) {
        return 0;
    }

    $object_ids = matamko_sanitize_object_ids(get_post_meta($layout_id, 'object_ids', true));

    if ($object_ids === []) {
        return 1;
    }

    return in_array((int) $location['object_id'], $object_ids, true) ? 2 : 0;
}

function matamko_get_matching_layout_id(): int
{
    $location = matamko_get_current_location();

    if ($location['location_type'] === '') {
        return 0;
    }

    $layouts = get_posts([
        'post_type'              => 'theme_layout',
        'post_status'            => 'publish',
        'posts_per_page'         => -1,
        'fields'                 => 'ids',
        'meta_key'               => 'is_active',
        'meta_value'             => '1',
        'orderby'                => ['date' => 'DESC', 'ID' => 'DESC'],
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ]);

    $best = ['id' => 0, 'match' => 0, 'priority' => PHP_INT_MIN, 'date' => '', 'id_tie' => 0];

    foreach ($layouts as $layout_id) {
        $layout_id = (int) $layout_id;
        $match     = matamko_layout_matches_location($layout_id, $location);

        if ($match === 0) {
            continue;
        }

        $priority = (int) get_post_meta($layout_id, 'priority', true);
        $date     = (string) get_post_field('post_date_gmt', $layout_id);

        if (
            $match > $best['match']
            || ($match === $best['match'] && $priority > $best['priority'])
            || ($match === $best['match'] && $priority === $best['priority'] && $date > $best['date'])
            || ($match === $best['match'] && $priority === $best['priority'] && $date === $best['date'] && $layout_id > $best['id_tie'])
        ) {
            $best = ['id' => $layout_id, 'match' => $match, 'priority' => $priority, 'date' => $date, 'id_tie' => $layout_id];
        }
    }

    return (int) $best['id'];
}

function matamko_layout_override(string $template): string
{
    if (is_admin() || matamko_is_elementor_editing_builder_post() || !matamko_is_elementor_loaded()) {
        return $template;
    }

    $layout_id = matamko_get_matching_layout_id();

    if ($layout_id <= 0) {
        return $template;
    }

    $layout_html = matamko_get_elementor_rendered_content($layout_id);

    if (!matamko_has_non_empty_rendered_content($layout_html)) {
        return $template;
    }

    $layout_template = get_template_directory() . '/template-parts/layout-render.php';

    if (!file_exists($layout_template)) {
        return $template;
    }

    $GLOBALS['matamko_active_layout_id'] = $layout_id;
    $GLOBALS['matamko_active_layout_html'] = $layout_html;

    return $layout_template;
}
add_filter('template_include', 'matamko_layout_override', 999);
