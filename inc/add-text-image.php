<?php
/**
 * Tools → Add Text + Image blocks.
 *
 * One-off admin action: puts an empty "Text + Image" section into the
 * Catalog Page Sections of every catalog page (all languages) that does not
 * have one yet — right before the first FAQ section, or at the end when the
 * page has no FAQ. Empty blocks render nothing, so the site looks the same
 * until an editor fills them in.
 *
 * Rows are moved by renaming their postmeta keys (category_sections_N_… →
 * category_sections_N+1_…) instead of re-saving the whole field through
 * ACF, so the stored values of the other sections are left untouched. Each
 * page's section meta is backed up to `_wow_text_image_backup` first.
 */

const WOW_TI_LAYOUT = 'text_image';
const WOW_TI_FIELDS = [
    'text_image_title' => 'field_cat_text_image_title',
    'text_image_desc'  => 'field_cat_text_image_desc',
    'text_image_image' => 'field_cat_text_image_image',
];

/** Catalog pages without a Text + Image section: [ id => insert position ]. */
function wow_text_image_plan() {
    $plan = [];
    $ids  = get_posts([
        'post_type'   => 'project_catalog',
        'post_status' => ['publish', 'draft', 'pending', 'private'],
        'numberposts' => -1,
        'fields'      => 'ids',
        'lang'        => '',
        'orderby'     => 'ID',
        'order'       => 'ASC',
    ]);
    foreach ($ids as $id) {
        $layouts = get_post_meta($id, 'category_sections', true);
        if (!is_array($layouts)) $layouts = [];
        $layouts = array_values($layouts);
        if (in_array(WOW_TI_LAYOUT, $layouts, true)) continue;
        $pos = array_search('faq', $layouts, true);
        $plan[(int) $id] = false === $pos ? count($layouts) : (int) $pos;
    }
    return $plan;
}

/** Insert an empty Text + Image row at $pos on one catalog page. */
function wow_text_image_insert($id, $pos) {
    global $wpdb;
    $layouts = get_post_meta($id, 'category_sections', true);
    if (!is_array($layouts)) $layouts = [];
    $layouts = array_values($layouts);
    if (in_array(WOW_TI_LAYOUT, $layouts, true)) return false;

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta}
         WHERE post_id = %d AND (meta_key LIKE %s OR meta_key LIKE %s)",
        $id, 'category\_sections%', '\_category\_sections%'
    ), ARRAY_A);
    if (!get_post_meta($id, '_wow_text_image_backup', true)) {
        update_post_meta($id, '_wow_text_image_backup', wp_slash(['time' => time(), 'meta' => $rows]));
    }

    // Shift rows >= $pos one place down, highest index first.
    $shift = [];
    foreach ($rows as $r) {
        if (preg_match('/^(_?category_sections_)(\d+)(_.+)$/', $r['meta_key'], $m) && (int) $m[2] >= $pos) {
            $shift[] = [(int) $r['meta_id'], $m[1] . ((int) $m[2] + 1) . $m[3], (int) $m[2]];
        }
    }
    usort($shift, static function ($a, $b) { return $b[2] <=> $a[2]; });
    foreach ($shift as [$meta_id, $new_key]) {
        $wpdb->update($wpdb->postmeta, ['meta_key' => $new_key], ['meta_id' => $meta_id]);
    }
    wp_cache_delete($id, 'post_meta');

    foreach (WOW_TI_FIELDS as $name => $key) {
        add_post_meta($id, "category_sections_{$pos}_{$name}", '');
        add_post_meta($id, "_category_sections_{$pos}_{$name}", $key);
    }
    array_splice($layouts, $pos, 0, [WOW_TI_LAYOUT]);
    update_post_meta($id, 'category_sections', $layouts);
    if (!get_post_meta($id, '_category_sections', true)) {
        update_post_meta($id, '_category_sections', 'field_category_sections');
    }
    clean_post_cache($id);
    return true;
}

add_action('admin_menu', static function () {
    add_management_page('Add Text + Image blocks', 'Add Text + Image blocks', 'manage_options', 'wow-add-text-image', 'wow_text_image_page');
});

function wow_text_image_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Not allowed');
    }
    echo '<div class="wrap"><h1>Add Text + Image blocks</h1>';

    if (isset($_POST['wow_ti_apply']) && check_admin_referer('wow_ti')) {
        $done = 0;
        foreach (wow_text_image_plan() as $id => $pos) {
            if (wow_text_image_insert($id, $pos)) $done++;
        }
        echo '<div class="notice notice-success"><p>Added an empty Text + Image section to ' . (int) $done . ' catalog pages.</p></div>';
    }

    $plan = wow_text_image_plan();
    if (!$plan) {
        echo '<p>Every catalog page already has a Text + Image section.</p></div>';
        return;
    }
    echo '<p>An empty <strong>Text + Image</strong> section will be added to these ' . count($plan) . ' catalog pages — before the FAQ, or at the end when there is no FAQ. Empty sections show nothing on the site.</p>';
    echo '<form method="post">';
    wp_nonce_field('wow_ti');
    submit_button('Apply', 'primary', 'wow_ti_apply');
    echo '</form><table class="widefat striped"><thead><tr><th>Page</th><th>Language</th><th>Position</th></tr></thead><tbody>';
    foreach ($plan as $id => $pos) {
        $layouts = get_post_meta($id, 'category_sections', true);
        $where   = is_array($layouts) && isset(array_values($layouts)[$pos]) ? 'before FAQ' : 'at the end';
        $lang    = function_exists('pll_get_post_language') ? (string) pll_get_post_language($id) : '';
        printf(
            '<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s</td></tr>',
            esc_url(get_edit_post_link($id)),
            esc_html(get_the_title($id)),
            esc_html($lang),
            esc_html($where)
        );
    }
    echo '</tbody></table></div>';
}
