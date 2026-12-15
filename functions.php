<?php
/**
 * Theme functions
 */

@ini_set('upload_max_filesize', '256M');
@ini_set('post_max_size', '256M');
add_filter('upload_size_limit', function() { return 256 * 1024 * 1024; });

require_once get_template_directory() . '/inc/acf-flexible-content.php';
require_once get_template_directory() . '/inc/polylang.php';
require_once get_template_directory() . '/inc/polylang-translate.php';
require_once get_template_directory() . '/inc/normalize-terms.php';
require_once get_template_directory() . '/inc/add-text-image.php';
require_once get_template_directory() . '/inc/convert-heic.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/responsive-images.php';
require_once get_template_directory() . '/inc/tracking.php';
require_once get_template_directory() . '/inc/blog.php';
require_once get_template_directory() . '/inc/blog-settings.php';

// Allow SVG uploads
function wow_allow_svg($mimes) {
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
}
add_filter('upload_mimes', 'wow_allow_svg');

// Enqueue scripts and styles
function wow_enqueue_assets() {
    $css_ver = file_exists(get_template_directory() . '/assets/css/main.css') ? filemtime(get_template_directory() . '/assets/css/main.css') : time();
    $js_ver = file_exists(get_template_directory() . '/assets/js/main.js') ? filemtime(get_template_directory() . '/assets/js/main.js') : time();

    wp_enqueue_style('wow-style', get_stylesheet_uri(), [], $css_ver);
    wp_enqueue_style('wow-main', get_template_directory_uri() . '/assets/css/main.css', [], $css_ver);
    wp_enqueue_script('wow-main', get_template_directory_uri() . '/assets/js/main.js', [], $js_ver, true);
}
add_action('wp_enqueue_scripts', 'wow_enqueue_assets');

// Mux Player (≈320 KB of JS + several MB of video) is loaded only on pages
// that have a player, only after the page has loaded and only when a player
// comes near the viewport (after the first interaction or 4 s); until then
// the video's poster frame is shown.
// Phones get at most 720p.
function wow_add_mux_player() {
    ?>
<script>
(function () {
    var players = document.querySelectorAll('mux-player[data-lazy]');
    if (!players.length) return;
    var loaded = false, watching = false;
    function load() {
        if (loaded) return;
        loaded = true;
        if (window.innerWidth < 768) players.forEach(function (p) { p.removeAttribute('min-resolution'); p.setAttribute('max-resolution', '720p'); });
        var s = document.createElement('script');
        s.type = 'module';
        s.src = 'https://cdn.jsdelivr.net/npm/@mux/mux-player@3/dist/mux-player.mjs';
        document.head.appendChild(s);
    }
    function watch() {
        if (watching) return;
        watching = true;
        if (!('IntersectionObserver' in window)) return load();
        var io = new IntersectionObserver(function (entries) {
            if (entries.some(function (e) { return e.isIntersecting; })) { io.disconnect(); load(); }
        }, { rootMargin: '300px' });
        players.forEach(function (p) { io.observe(p); });
    }
    // start after the first interaction or 4 s after load, so the video does
    // not compete with the first screen for bandwidth
    function arm() {
        ['scroll', 'pointerdown', 'touchstart', 'keydown', 'mousemove'].forEach(function (ev) {
            window.addEventListener(ev, watch, { once: true, passive: true });
        });
        setTimeout(watch, 4000);
    }
    if (document.readyState === 'complete') arm(); else window.addEventListener('load', arm);
})();
</script>
    <?php
}
add_action('wp_footer', 'wow_add_mux_player', 99);

// Theme setup
function wow_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption']);

    register_nav_menus([
        'primary' => 'Primary Menu',
        'footer' => 'Footer Menu',
    ]);
}
add_action('after_setup_theme', 'wow_setup');

// Get Instagram photos using Social Feed Gallery plugin token
function wow_get_instagram_photos($count = 12) {
    // Get token from Social Feed Gallery plugin
    $accounts = get_option('insta_gallery_accounts', []);

    if (empty($accounts)) {
        return [];
    }

    // Get first account's token
    $account = reset($accounts);
    $token = $account['access_token'] ?? '';

    if (empty($token)) {
        return [];
    }

    $transient_key = 'wow_instagram_photos';
    $photos = get_transient($transient_key);

    if ($photos !== false) {
        return array_slice($photos, 0, $count);
    }

    $url = 'https://graph.instagram.com/me/media?fields=id,media_type,media_url,permalink,thumbnail_url,caption&access_token=' . $token;
    $response = wp_remote_get($url);

    if (is_wp_error($response)) {
        return [];
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (empty($data['data'])) {
        return [];
    }

    $photos = [];
    foreach ($data['data'] as $item) {
        // Caption is used as alt text; trim to the first sentence/line so the
        // alt stays short for screen readers and text-only views.
        $caption = trim((string) ($item['caption'] ?? ''));
        if ($caption !== '') {
            $first_line = strtok($caption, "\r\n");
            $caption = $first_line !== false ? $first_line : $caption;
            if (mb_strlen($caption) > 120) {
                $caption = rtrim(mb_substr($caption, 0, 117)) . '…';
            }
        }
        if ($item['media_type'] === 'IMAGE' || $item['media_type'] === 'CAROUSEL_ALBUM') {
            $photos[] = [
                'url' => $item['media_url'],
                'link' => $item['permalink'],
                'caption' => $caption,
            ];
        } elseif ($item['media_type'] === 'VIDEO' && !empty($item['thumbnail_url'])) {
            $photos[] = [
                'url' => $item['thumbnail_url'],
                'link' => $item['permalink'],
                'caption' => $caption,
            ];
        }
    }

    set_transient($transient_key, $photos, 5 * MINUTE_IN_SECONDS);

    return array_slice($photos, 0, $count);
}

// Clear Instagram cache
function wow_clear_instagram_cache() {
    delete_transient('wow_instagram_photos');
}

// Add admin bar button to clear Instagram cache
function wow_admin_bar_instagram_cache($wp_admin_bar) {
    if (!current_user_can('manage_options')) {
        return;
    }

    if (isset($_GET['clear_instagram_cache'])) {
        wow_clear_instagram_cache();
    }

    $wp_admin_bar->add_node([
        'id' => 'clear-instagram-cache',
        'title' => 'Clear Instagram Cache',
        'href' => add_query_arg('clear_instagram_cache', '1'),
    ]);
}
add_action('admin_bar_menu', 'wow_admin_bar_instagram_cache', 100);

// Register Wedding Projects custom post type
function wow_register_wedding_projects() {
    $labels = [
        'name'                  => 'Projects',
        'singular_name'         => 'Project',
        'menu_name'             => 'Projects',
        'name_admin_bar'        => 'Project',
        'add_new'               => 'Add New',
        'add_new_item'          => 'Add New Project',
        'new_item'              => 'New Project',
        'edit_item'             => 'Edit Project',
        'view_item'             => 'View Project',
        'all_items'             => 'All Projects',
        'search_items'          => 'Search Projects',
        'not_found'             => 'No projects found.',
        'not_found_in_trash'    => 'No projects found in Trash.',
        'featured_image'        => 'Featured Image',
        'set_featured_image'    => 'Set featured image',
        'remove_featured_image' => 'Remove featured image',
        'use_featured_image'    => 'Use as featured image',
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => ['slug' => 'wedding-projects'],
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-heart',
        'supports'           => ['title', 'editor', 'thumbnail', 'excerpt'],
        'show_in_rest'       => true,
    ];

    register_post_type('wedding_project', $args);
}
add_action('init', 'wow_register_wedding_projects');

// Register Project Catalog CPT — replaces the project_category taxonomy in the admin UI
// so editing a catalog feels like editing a page (title + page-attributes + sidebar).
// Uses a temporary rewrite slug ('catalog') during the migration to avoid colliding
// with the taxonomy's still-active 'project-category' rewrite. Will be switched to
// 'project-category' in the final cleanup step.
function wow_register_project_catalog() {
    $labels = [
        'name'                  => 'Catalogs',
        'singular_name'         => 'Catalog',
        'menu_name'             => 'Catalogs',
        'name_admin_bar'        => 'Catalog',
        'add_new'               => 'Add New',
        'add_new_item'          => 'Add New Catalog',
        'new_item'              => 'New Catalog',
        'edit_item'             => 'Edit Catalog',
        'view_item'             => 'View Catalog',
        'all_items'             => 'All Catalogs',
        'search_items'          => 'Search Catalogs',
        'parent_item_colon'     => 'Parent Catalog:',
        'not_found'             => 'No catalogs found.',
        'not_found_in_trash'    => 'No catalogs found in Trash.',
    ];

    register_post_type('project_catalog', [
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => 'project_catalog',
        // Give WP a rewrite slug (so the admin shows the Edit-permalink button
        // and sample permalinks resolve). The public URL is rewritten to
        // top-level via post_type_link + the 'request' filter below.
        'rewrite'            => ['slug' => 'catalog', 'with_front' => false],
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => true,
        'menu_position'      => 6,
        'menu_icon'          => 'dashicons-book-alt',
        'supports'           => ['title', 'page-attributes', 'thumbnail'],
        'show_in_rest'       => true,
    ]);
}
add_action('init', 'wow_register_project_catalog');

// project_catalog permalinks are top-level: /my-catalog/ (no 'project-category/'
// prefix). We override post_type_link so the editor/preview links are right,
// and register matching rewrite rules at 'bottom' priority so WordPress core
// Pages/CPT-archive rules keep winning first (pages like /about/ or the
// /wedding-projects/ CPT archive stay accessible).
add_filter('post_type_link', function ($link, $post) {
    if ($post->post_type !== 'project_catalog') return $link;
    $ancestors = array_reverse(get_post_ancestors($post));
    $slugs = [];
    foreach ($ancestors as $aid) {
        $a = get_post($aid);
        if ($a) $slugs[] = $a->post_name;
    }
    $slugs[] = $post->post_name;
    return user_trailingslashit(home_url('/' . implode('/', $slugs)));
}, 10, 2);

// WP's built-in Pages rewrite rule (`(.?.+?)(?:/([0-9]+))?/?$`) catches any
// top-level path first and turns it into ?pagename=... Before WordPress 404s
// because that pagename is not a real Page, check if it's a project_catalog
// slug (or slug path) and swap the query over to the CPT.
add_filter('request', function ($query_vars) {
    if (empty($query_vars['pagename'])) return $query_vars;
    $path = $query_vars['pagename'];

    // Resolve to an unambiguous post ID. We must NOT leave a slug-based query
    // var (name/pagename/CPT) behind: several projects legitimately share a
    // post_name across catalogs/languages, and Polylang's parse_query would
    // otherwise re-resolve that slug and overwrite our chosen post with the
    // wrong same-slug sibling. So we clear every slug var and pin only `p`.
    $pin_post = function ($id, $post_type) use ($query_vars) {
        unset(
            $query_vars['pagename'],
            $query_vars['name'],
            $query_vars['page'],
            $query_vars['project_catalog'],
            $query_vars['wedding_project']
        );
        $query_vars['post_type'] = $post_type;
        $query_vars['p'] = (int) $id;
        return $query_vars;
    };

    // 1) Exact match to a catalog post (handles /parent/ and /parent/child/).
    $catalog = get_page_by_path($path, OBJECT, 'project_catalog');
    if ($catalog) {
        return $pin_post($catalog->ID, 'project_catalog');
    }

    // 2) Last segment is a wedding_project, the rest is the catalog path.
    // Two projects may legitimately share a post_name as long as they live
    // under different ACF catalogs (see the wp_unique_post_slug filter), so
    // we cannot use get_page_by_path here — it returns the first match by id
    // and would misroute the project under the other catalog. Look up every
    // project with that slug and pick the one whose ACF catalog matches the
    // url's catalog.
    $parts = explode('/', $path);
    if (count($parts) >= 2) {
        $project_slug = array_pop($parts);
        $catalog_path = implode('/', $parts);
        $catalog = get_page_by_path($catalog_path, OBJECT, 'project_catalog');
        if ($catalog) {
            $candidates = get_posts([
                'post_type'      => 'wedding_project',
                'name'           => $project_slug,
                'posts_per_page' => -1,
                'post_status'    => 'publish',
            ]);
            foreach ($candidates as $project) {
                if ((int) get_post_meta($project->ID, 'project_catalog', true) === (int) $catalog->ID) {
                    return $pin_post($project->ID, 'wedding_project');
                }
            }
        }
    }

    return $query_vars;
});

// Admin "sample permalink" (the one shown on the edit screen with the Edit
// button) is generated from the CPT rewrite slug and returns
// http://host/catalog/%postname%/. Rewrite it to /%postname%/ so the UI shows
// the real public URL and still exposes the Edit-permalink button.
add_filter('get_sample_permalink', function ($permalink, $post_id, $title, $name, $post) {
    if (!$post || $post->post_type !== 'project_catalog') return $permalink;
    if (!is_array($permalink) || count($permalink) < 2) return $permalink;
    $ancestors = array_reverse(get_post_ancestors($post));
    $prefix = '';
    foreach ($ancestors as $aid) {
        $a = get_post($aid);
        if ($a) $prefix .= $a->post_name . '/';
    }
    $home = trailingslashit(home_url('/'));
    $permalink[0] = $home . $prefix . '%postname%/';
    return $permalink;
}, 10, 5);

// wedding_project permalinks: /<catalog-path>/<project-slug>/, driven by the
// ACF project_catalog field. Falls back to the default CPT URL when the
// project hasn't been tied to a catalog yet.
add_filter('post_type_link', function ($link, $post) {
    if ($post->post_type !== 'wedding_project') return $link;
    $catalog_id = (int) get_post_meta($post->ID, 'project_catalog', true);
    if (!$catalog_id) return $link;
    $catalog = get_post($catalog_id);
    if (!$catalog || $catalog->post_type !== 'project_catalog') return $link;

    $slugs = [];
    foreach (array_reverse(get_post_ancestors($catalog)) as $aid) {
        $a = get_post($aid);
        if ($a) $slugs[] = $a->post_name;
    }
    $slugs[] = $catalog->post_name;
    $slugs[] = $post->post_name;
    return user_trailingslashit(home_url('/' . implode('/', $slugs)));
}, 10, 2);

// Allow two wedding_project posts to share a post_name as long as they live
// under different ACF catalogs. WP enforces global post_name uniqueness for
// flat (non-hierarchical) post types, but our URLs are scoped to the catalog
// path (/<catalog-path>/<project-slug>/), so "monaco" under Weddings and
// "monaco" under Private Party are distinct urls and shouldn't collide.
add_filter('wp_unique_post_slug', function ($slug, $post_id, $post_status, $post_type, $post_parent, $original_slug) {
    if ($post_type !== 'wedding_project') return $slug;
    if ($slug === $original_slug) return $slug; // WP didn't suffix; nothing to override

    // Determine which catalog this post belongs to. On a fresh insert ACF
    // meta isn't saved yet; fall back to the in-flight $_POST value.
    $my_catalog = (int) get_post_meta($post_id, 'project_catalog', true);
    if (!$my_catalog && isset($_POST['acf']['field_wp_project_catalog'])) {
        $my_catalog = (int) $_POST['acf']['field_wp_project_catalog'];
    }
    if (!$my_catalog) return $slug; // unknown catalog → play it safe with WP's suffix

    global $wpdb;
    $real_collision = $wpdb->get_var($wpdb->prepare(
        "SELECT p.ID FROM {$wpdb->posts} p
         JOIN {$wpdb->postmeta} pm ON pm.post_id=p.ID AND pm.meta_key='project_catalog'
         WHERE p.post_name = %s
           AND p.post_type = 'wedding_project'
           AND p.ID <> %d
           AND p.post_status NOT IN ('trash')
           AND CAST(pm.meta_value AS UNSIGNED) = %d
         LIMIT 1",
        $original_slug, $post_id, $my_catalog
    ));
    return $real_collision ? $slug : $original_slug;
}, 10, 6);

// After a project save, mirror the ACF catalog pick back onto the internal
// project_category taxonomy so tax_query-based code (catalog_grid auto list,
// etc) keeps returning the right project set. Lookup goes through the
// catalog's _synced_term_id meta — looking up the term by post_name is wrong
// because two catalogs under different parents (e.g. "Wedding in France" and
// "Private Party in France") share the same post_name and would resolve to
// the same term, scrambling assignments.
add_action('acf/save_post', function ($post_id) {
    if (!is_numeric($post_id)) return;
    $post_id = (int) $post_id;
    if (get_post_type($post_id) !== 'wedding_project') return;
    $catalog_id = (int) get_field('project_catalog', $post_id);
    if (!$catalog_id) {
        wp_set_object_terms($post_id, [], 'project_category');
        return;
    }
    $catalog = get_post($catalog_id);
    if (!$catalog || $catalog->post_type !== 'project_catalog') return;
    $term_id = (int) get_post_meta($catalog_id, '_synced_term_id', true);
    if (!$term_id || !term_exists($term_id, 'project_category')) {
        $term_id = (int) wow_sync_catalog_to_term($catalog_id);
    }
    if ($term_id) {
        wp_set_object_terms($post_id, [$term_id], 'project_category', false);
    }
}, 20);

// Hide the native Catalogs taxonomy metabox on wedding_project edits so the
// ACF field is the single UI entry point.
add_action('add_meta_boxes_wedding_project', function () {
    remove_meta_box('project_categorydiv', 'wedding_project', 'side');
});

// Quick Edit on the projects list still shows the taxonomy checklist.
// Widen the default fixed-height scroll area so every catalog is visible.
add_action('admin_head-edit.php', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'wedding_project') return;
    echo '<style>
        .inline-edit-row .inline-edit-categories ul.cat-checklist,
        .inline-edit-row ul.categorychecklist {
            max-height: 500px !important;
            min-height: 300px;
        }
    </style>';
});

// 301 redirect /wedding-projects/<slug>/ (default CPT single URL) to the
// canonical /<catalog-path>/<slug>/ so we don't have duplicate URLs.
add_action('template_redirect', function () {
    if (!is_singular('wedding_project')) return;
    $request = trim(preg_replace('#\?.*#', '', $_SERVER['REQUEST_URI'] ?? ''), '/');
    $home_path = trim(parse_url(home_url('/'), PHP_URL_PATH) ?? '', '/');
    if ($home_path && strpos($request, $home_path) === 0) {
        $request = trim(substr($request, strlen($home_path)), '/');
    }
    if (strpos($request, 'wedding-projects/') !== 0) return;
    $canonical = get_permalink(get_queried_object_id());
    if ($canonical && strpos($canonical, '/wedding-projects/') === false) {
        wp_safe_redirect($canonical, 301);
        exit;
    }
});

// 301 redirect /catalog/<slug>/ (WP's default CPT single URL) to the
// top-level /<slug>/ so we don't end up with duplicate URLs.
add_action('template_redirect', function () {
    if (!is_singular('project_catalog')) return;
    $request = trim($_SERVER['REQUEST_URI'] ?? '', '/');
    $request = preg_replace('#\?.*#', '', $request);
    // Strip the WP install prefix (e.g. /wow/) so we can test against slugs.
    $home_path = trim(parse_url(home_url('/'), PHP_URL_PATH) ?? '', '/');
    if ($home_path && strpos($request, $home_path) === 0) {
        $request = trim(substr($request, strlen($home_path)), '/');
    }
    if (strpos($request, 'catalog/') !== 0) return;
    $canonical = get_permalink(get_queried_object_id());
    if ($canonical) { wp_safe_redirect($canonical, 301); exit; }
});

// project_category taxonomy — kept as an internal link between wedding_project
// posts and project_catalog CPT posts (so tax_query still works on archive
// pages). No public URL, no top-level menu: the CPT owns the UI now.
function wow_register_project_category() {
    register_taxonomy('project_category', 'wedding_project', [
        'labels'            => [
            'name'          => 'Catalogs',
            'singular_name' => 'Catalog',
            'menu_name'     => 'Catalogs',
        ],
        'hierarchical'      => true,
        'public'            => false,
        'publicly_queryable'=> false,
        'show_ui'           => true,  // still show the metabox on Project edit
        'show_in_menu'      => false,
        'show_in_rest'      => false,
        'show_admin_column' => true,
        'rewrite'           => false,
    ]);
}
add_action('init', 'wow_register_project_category');

// Keep the project_category term hierarchy synchronised with project_catalog
// posts, so tax_query on a Project still resolves to the right catalog.
//
// Architecture: the catalog's _synced_term_id post meta is the source of
// truth for the catalog<->term link. The term's slug does NOT have to match
// the catalog's post_name — WP unique-suffixes term slugs when sibling
// catalogs share the same post_name (e.g. "Wedding in France" and "Private
// Party in France" both with post_name=france), and that's fine: we never
// look terms up by slug here. The previous implementation dropped the
// stored mapping on slug mismatch and recreated a new term every save,
// silently re-pointing the catalog at an empty term while the projects
// stayed attached to the old one. That was the bug behind "projects
// disappeared from the catalog page".
function wow_sync_catalog_to_term($post_id) {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'project_catalog') return null;
    if ($post->post_status !== 'publish') return null;

    $term_id = (int) get_post_meta($post_id, '_synced_term_id', true);
    if ($term_id) {
        $t = get_term($term_id, 'project_category');
        if (!$t || is_wp_error($t)) {
            // The mirror term was hard-deleted; drop the stale mapping and
            // fall through to creation. (Slug drift is intentionally
            // ignored — the stored term id stays authoritative.)
            delete_post_meta($post_id, '_synced_term_id');
            $term_id = 0;
        }
    }

    $parent_term_id = 0;
    if ($post->post_parent) {
        $parent_tid = (int) get_post_meta($post->post_parent, '_synced_term_id', true);
        if ($parent_tid && term_exists($parent_tid, 'project_category')) {
            $parent_term_id = $parent_tid;
        }
    }

    if ($term_id) {
        // Only refresh the term's metadata when this catalog is its sole
        // owner, so we don't ping-pong name/parent on a term shared with
        // another catalog (cleanup script splits those).
        $shared = $GLOBALS['wpdb']->get_var($GLOBALS['wpdb']->prepare(
            "SELECT post_id FROM {$GLOBALS['wpdb']->postmeta}
             WHERE meta_key='_synced_term_id' AND meta_value=%d AND post_id<>%d LIMIT 1",
            $term_id, $post_id
        ));
        if (!$shared) {
            wp_update_term($term_id, 'project_category', [
                'name'   => $post->post_title,
                'parent' => $parent_term_id,
                // Don't rewrite the slug — it may have been WP-uniqued and
                // we don't care, the id is what matters.
            ]);
        }
        return $term_id;
    }

    // No stored mapping — create a fresh mirror term. WP will append a
    // numeric suffix to the slug if it collides with a sibling catalog's
    // term; that's expected and harmless because we identify by id.
    $slug = $post->post_name ?: sanitize_title($post->post_title);
    $inserted = wp_insert_term($post->post_title, 'project_category', [
        'slug'   => $slug,
        'parent' => $parent_term_id,
    ]);
    if (is_wp_error($inserted)) {
        if (in_array('term_exists', $inserted->get_error_codes(), true)) {
            $existing_id = (int) $inserted->get_error_data('term_exists');
            if ($existing_id) {
                update_post_meta($post_id, '_synced_term_id', $existing_id);
                return $existing_id;
            }
        }
        error_log('wow_sync_catalog_to_term: wp_insert_term failed for post ' . $post_id . ' - ' . $inserted->get_error_message());
        return null;
    }
    $term_id = (int) $inserted['term_id'];
    update_post_meta($post_id, '_synced_term_id', $term_id);
    return $term_id;
}

add_action('save_post_project_catalog', function ($post_id, $post) {
    if (wp_is_post_revision($post_id)) return;
    wow_sync_catalog_to_term($post_id);
}, 10, 2);

// Self-heal: on every admin page load (guarded by a 5-minute transient so we
// don't scan on every request), make sure each published catalog still has a
// mirror term. We only call sync when the link is genuinely broken — slug
// drift alone is no longer a trigger, since the previous behaviour ended up
// detaching catalogs from terms full of existing projects.
add_action('admin_init', function () {
    if (get_transient('wow_catalogs_backfilled')) return;
    set_transient('wow_catalogs_backfilled', 1, 5 * MINUTE_IN_SECONDS);
    $posts = get_posts([
        'post_type' => 'project_catalog',
        'post_status' => 'publish',
        'posts_per_page' => -1,
    ]);
    foreach ($posts as $p) {
        $stored = (int) get_post_meta($p->ID, '_synced_term_id', true);
        if ($stored && term_exists($stored, 'project_category')) continue;
        wow_sync_catalog_to_term($p->ID);
    }
});

// Manual "force resync" action — clears the transient, prints a verbose
// per-catalog report, and also inserts rows via raw SQL when wp_insert_term
// keeps bailing out on live.
// Trigger:  /wp-admin/admin.php?action=wow_resync_catalogs
add_action('admin_action_wow_resync_catalogs', function () {
    if (!current_user_can('manage_options')) wp_die('Insufficient permissions.');
    global $wpdb;
    delete_transient('wow_catalogs_backfilled');

    header('Content-Type: text/html; charset=utf-8');
    echo '<pre style="font:13px ui-monospace,monospace;padding:16px;background:#f6f7f7;color:#1d2327;">';
    echo "=== Catalog → term resync ===\n\n";

    $posts = get_posts([
        'post_type' => 'project_catalog',
        'post_status' => 'publish',
        'posts_per_page' => -1,
    ]);
    echo "Catalog posts: " . count($posts) . "\n\n";

    foreach ($posts as $p) {
        $slug = $p->post_name ?: sanitize_title($p->post_title);
        echo "• #{$p->ID}  {$p->post_title}  [slug={$slug}, parent_post={$p->post_parent}]\n";
        $stored = (int) get_post_meta($p->ID, '_synced_term_id', true);
        $stored_ok = $stored && term_exists($stored, 'project_category');
        echo "    stored term id: " . ($stored_ok ? "{$stored} ✓" : ($stored ? "{$stored} (missing)" : "(none)")) . "\n";

        $term_id = wow_sync_catalog_to_term($p->ID);
        if ($term_id) {
            echo "    → WP API sync ok, term id = {$term_id}\n";
            continue;
        }

        // Fallback: insert the term row via raw SQL (handles the rare case
        // where wp_insert_term fatals under cache/filter weirdness on live).
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT t.term_id FROM {$wpdb->terms} t
             JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id
             WHERE tt.taxonomy='project_category' AND t.slug=%s LIMIT 1",
            $slug
        ));
        if ($existing) {
            update_post_meta($p->ID, '_synced_term_id', (int) $existing);
            echo "    → SQL: reused existing term {$existing}\n";
            continue;
        }
        $parent_term = 0;
        if ($p->post_parent) {
            $parent_term = (int) get_post_meta($p->post_parent, '_synced_term_id', true);
        }
        $ok_term = $wpdb->insert($wpdb->terms, ['name' => $p->post_title, 'slug' => $slug]);
        if (!$ok_term) { echo "    → FAILED inserting into wp_terms\n"; continue; }
        $new_term_id = (int) $wpdb->insert_id;
        $ok_tax = $wpdb->insert($wpdb->term_taxonomy, [
            'term_id' => $new_term_id,
            'taxonomy' => 'project_category',
            'description' => '',
            'parent' => $parent_term,
            'count' => 0,
        ]);
        if (!$ok_tax) { echo "    → FAILED inserting into wp_term_taxonomy\n"; continue; }
        update_post_meta($p->ID, '_synced_term_id', $new_term_id);
        clean_term_cache($new_term_id, 'project_category');
        echo "    → SQL: created term {$new_term_id}\n";
    }

    echo "\nDone.\n";
    echo '</pre>';
    echo '<p><a href="' . esc_url(admin_url('edit.php?post_type=project_catalog')) . '">← Back to Catalogs</a></p>';
    exit;
});

add_action('before_delete_post', function ($post_id) {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'project_catalog') return;
    // Look the term up via stored meta — get_term_by('slug', $post->post_name)
    // would catch the wrong term when sibling catalogs share post_name (the
    // top-level Wedding/Private-Party hierarchies do, by design), and would
    // delete a still-active term plus all its term_relationships.
    $term_id = (int) get_post_meta($post_id, '_synced_term_id', true);
    if (!$term_id || !term_exists($term_id, 'project_category')) return;
    // Only delete the mirror term if this catalog is the sole owner.
    $shared = $GLOBALS['wpdb']->get_var($GLOBALS['wpdb']->prepare(
        "SELECT post_id FROM {$GLOBALS['wpdb']->postmeta}
         WHERE meta_key='_synced_term_id' AND meta_value=%d AND post_id<>%d LIMIT 1",
        $term_id, $post_id
    ));
    if (!$shared) {
        wp_delete_term($term_id, 'project_category');
    }
});

// One-shot repair tool for the term/relationship damage caused by the old
// sync (slug-collision recreated terms on every save, leaving catalogs
// pointing at empty mirrors while projects stayed on orphan terms).
//
// Trigger:  /wp-admin/admin.php?action=wow_cleanup_catalog_terms          (dry run)
//           /wp-admin/admin.php?action=wow_cleanup_catalog_terms&execute=1  (apply)
//
// Steps:
//   1. Split shared _synced_term_id between catalogs (keep the one whose
//      title matches the term name; the rest get a fresh mirror term).
//   2. Re-tag every wedding_project to its ACF project_catalog's term.
//   3. Delete project_category terms nothing points to.
add_action('admin_action_wow_cleanup_catalog_terms', function () {
    if (!current_user_can('manage_options')) wp_die('Insufficient permissions.');
    $execute = !empty($_GET['execute']);
    global $wpdb;

    header('Content-Type: text/html; charset=utf-8');
    echo '<pre style="font:13px ui-monospace,monospace;padding:16px;background:#f6f7f7;color:#1d2327;">';
    echo "=== Catalog/term cleanup (" . ($execute ? 'EXECUTE' : 'DRY RUN') . ") ===\n\n";

    // ---- Step 1: split shared _synced_term_id values --------------------
    echo "-- Step 1: shared _synced_term_id resolution --\n";
    $shared_rows = $wpdb->get_results(
        "SELECT meta_value AS term_id, GROUP_CONCAT(post_id ORDER BY post_id) AS post_ids
         FROM {$wpdb->postmeta}
         WHERE meta_key='_synced_term_id' AND meta_value REGEXP '^[0-9]+$'
         GROUP BY meta_value HAVING COUNT(*) > 1"
    );
    if (!$shared_rows) {
        echo "  (no shared mappings)\n";
    }
    foreach ($shared_rows as $row) {
        $term_id = (int) $row->term_id;
        $post_ids = array_map('intval', explode(',', $row->post_ids));
        $term = get_term($term_id, 'project_category');
        $term_name = $term && !is_wp_error($term) ? $term->name : '(missing term)';
        echo "  term {$term_id} \"{$term_name}\" shared by: " . implode(', ', $post_ids) . "\n";

        // Pick the keeper: title === term name wins, otherwise lowest id.
        $keeper = null;
        if ($term && !is_wp_error($term)) {
            foreach ($post_ids as $pid) {
                $p = get_post($pid);
                if ($p && trim(strtolower($p->post_title)) === trim(strtolower($term->name))) {
                    $keeper = $pid; break;
                }
            }
        }
        if (!$keeper) $keeper = min($post_ids);
        echo "    keeper: {$keeper}\n";

        foreach ($post_ids as $pid) {
            if ($pid === $keeper) continue;
            $p = get_post($pid);
            $title = $p ? $p->post_title : '?';
            $status = $p ? $p->post_status : '?';
            // For non-published catalogs (trash/draft/auto-draft) we just
            // drop the shared mapping — wow_sync_catalog_to_term skips
            // them and we don't want a phantom mirror term either.
            if (!$p || $status !== 'publish') {
                echo "    detach {$pid} \"{$title}\" [{$status}] → drop meta only\n";
                if ($execute) delete_post_meta($pid, '_synced_term_id');
                continue;
            }
            echo "    detach {$pid} \"{$title}\" → ";
            if ($execute) {
                delete_post_meta($pid, '_synced_term_id');
                $new_term_id = (int) wow_sync_catalog_to_term($pid);
                echo $new_term_id ? "new term {$new_term_id}\n" : "FAILED\n";
            } else {
                echo "(would create new mirror term)\n";
            }
        }
    }
    echo "\n";

    // ---- Step 2: re-tag wedding_projects from ACF -----------------------
    echo "-- Step 2: re-tag wedding_project term_relationships from ACF --\n";
    $projects = get_posts([
        'post_type' => 'wedding_project',
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
        'posts_per_page' => -1,
    ]);
    $relinked = 0; $cleared = 0; $skipped = 0;
    foreach ($projects as $proj) {
        $catalog_id = (int) get_post_meta($proj->ID, 'project_catalog', true);
        $current_term_ids = wp_get_object_terms($proj->ID, 'project_category', ['fields' => 'ids']);
        if (is_wp_error($current_term_ids)) $current_term_ids = [];

        if (!$catalog_id) {
            if (!empty($current_term_ids)) {
                echo "  #{$proj->ID} \"{$proj->post_title}\" — no ACF catalog, would clear " . count($current_term_ids) . " term(s)\n";
                if ($execute) wp_set_object_terms($proj->ID, [], 'project_category');
                $cleared++;
            }
            continue;
        }
        $target_term = (int) get_post_meta($catalog_id, '_synced_term_id', true);
        if (!$target_term && $execute) {
            $target_term = (int) wow_sync_catalog_to_term($catalog_id);
        }
        if (!$target_term) {
            echo "  #{$proj->ID} \"{$proj->post_title}\" — catalog {$catalog_id} has no _synced_term_id, SKIP\n";
            $skipped++;
            continue;
        }
        if ($current_term_ids === [$target_term]) continue; // already correct
        $catalog_title = get_the_title($catalog_id);
        $current_str = empty($current_term_ids) ? 'none' : implode(',', $current_term_ids);
        echo "  #{$proj->ID} \"{$proj->post_title}\" → catalog {$catalog_id} \"{$catalog_title}\" term {$target_term}  (was: {$current_str})\n";
        if ($execute) wp_set_object_terms($proj->ID, [$target_term], 'project_category', false);
        $relinked++;
    }
    echo "  -> relinked={$relinked} cleared={$cleared} skipped={$skipped}\n\n";

    // ---- Step 3: drop orphan terms --------------------------------------
    echo "-- Step 3: drop orphan project_category terms --\n";
    $referenced = $wpdb->get_col(
        "SELECT DISTINCT CAST(meta_value AS UNSIGNED) FROM {$wpdb->postmeta}
         WHERE meta_key='_synced_term_id' AND meta_value REGEXP '^[0-9]+$'"
    );
    $referenced = array_map('intval', $referenced ?: []);
    $orphans = $wpdb->get_results(
        "SELECT t.term_id, t.name, t.slug
         FROM {$wpdb->terms} t
         JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id
         WHERE tt.taxonomy='project_category'"
    );
    $deleted = 0; $kept_with_relationships = 0;
    foreach ($orphans as $o) {
        if (in_array((int) $o->term_id, $referenced, true)) continue;
        // Don't drop a term that still holds project_category relationships;
        // those relationships should have been re-tagged in step 2.
        $rel_count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->term_relationships} tr
             JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=tr.term_taxonomy_id
             WHERE tt.term_id=%d AND tt.taxonomy='project_category'",
            $o->term_id
        ));
        if ($rel_count > 0) {
            echo "  KEEP term {$o->term_id} \"{$o->name}\" (slug={$o->slug}) — still has {$rel_count} relationship(s)\n";
            $kept_with_relationships++;
            continue;
        }
        echo "  drop term {$o->term_id} \"{$o->name}\" (slug={$o->slug})\n";
        if ($execute) wp_delete_term((int) $o->term_id, 'project_category');
        $deleted++;
    }
    echo "  -> deleted={$deleted} kept_with_rels={$kept_with_relationships}\n\n";

    echo "Done. " . ($execute ? '' : "(dry run — append &execute=1 to apply)\n");
    echo '</pre>';
    echo '<p><a href="' . esc_url(admin_url('edit.php?post_type=project_catalog')) . '">← Back to Catalogs</a></p>';
    exit;
});

// One-shot: set every wedding_project featured image to LogoG5.jpg.
// Trigger:  /wp-admin/admin.php?action=wow_set_default_thumb
//           /wp-admin/admin.php?action=wow_set_default_thumb&execute=1
//           &force=1 overwrites projects that already have a thumbnail
add_action('admin_action_wow_set_default_thumb', function () {
    if (!current_user_can('manage_options')) wp_die('Insufficient permissions.');
    $execute = !empty($_GET['execute']);
    $force = !empty($_GET['force']);

    $logo_url = 'http://localhost/wow/wp-content/uploads/2026/05/LogoG5.jpg';
    $attach_id = attachment_url_to_postid($logo_url);

    header('Content-Type: text/html; charset=utf-8');
    echo '<pre style="font:13px ui-monospace,monospace;padding:16px;background:#f6f7f7;color:#1d2327;">';
    echo "=== Set default featured image (" . ($execute ? 'EXECUTE' : 'DRY RUN') . ($force ? ', FORCE' : '') . ") ===\n";
    echo "Image: {$logo_url}\nAttachment ID: " . ($attach_id ?: '(NOT FOUND)') . "\n\n";

    if (!$attach_id) {
        echo "Cannot resolve attachment from URL — aborting.\n</pre>";
        exit;
    }

    $posts = get_posts([
        'post_type' => ['wedding_project', 'project_catalog'],
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
        'posts_per_page' => -1,
    ]);

    $set = 0; $skipped = 0;
    foreach ($posts as $p) {
        $current = (int) get_post_thumbnail_id($p->ID);
        if ($current && !$force) {
            echo "  [{$p->post_type}] #{$p->ID} \"{$p->post_title}\" — already has thumb #{$current}, SKIP\n";
            $skipped++;
            continue;
        }
        echo "  [{$p->post_type}] #{$p->ID} \"{$p->post_title}\" — set thumb #{$attach_id}" . ($current ? " (was #{$current})" : '') . "\n";
        if ($execute) set_post_thumbnail($p->ID, $attach_id);
        $set++;
    }

    echo "\n-> set={$set} skipped={$skipped}\n";
    echo ($execute ? "Done.\n" : "(dry run — append &execute=1 to apply; &force=1 also overwrites existing thumbs)\n");
    echo '</pre>';
    echo '<p><a href="' . esc_url(admin_url('edit.php?post_type=wedding_project')) . '">← Back to Projects</a></p>';
    exit;
});

// Bump a stored version so the rewrite rules get flushed whenever we change
// CPT/taxonomy registration. Cheap on every request (simple option check).
add_action('init', function () {
    $v = '10';
    if (get_option('wow_rewrite_version') !== $v) {
        flush_rewrite_rules(false);
        update_option('wow_rewrite_version', $v);
    }
}, 99);

// Disable admin bar on frontend
add_filter('show_admin_bar', '__return_false');

// Redirect empty pages (404, or a Page/CPT with no ACF sections and no
// post_content) to the home page so visitors never land on a blank screen.
// Each post type stores its sections in a different ACF flexible field
// (page_sections / category_sections / project_sections), so we look up the
// right field per post type.
add_action('template_redirect', function () {
    if (is_admin() || is_preview() || is_robots() || is_feed()) return;
    if (is_front_page() || is_home()) return;

    $should_redirect = false;

    // Missing URLs answer 404 with a helpful page (404.php): redirecting them
    // to the home page made every typo / removed URL a "soft 404" for Google.
    // Known old addresses are 301-mapped in inc/seo.php before this runs.
    if (is_404()) {
        return;
    } elseif (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            $section_field_by_type = [
                'page'            => 'page_sections',
                'project_catalog' => 'category_sections',
                'wedding_project' => 'project_sections',
            ];
            $field = $section_field_by_type[$post->post_type] ?? null;

            $sections = $field && function_exists('get_field') ? get_field($field, $post->ID) : null;
            $has_sections = is_array($sections) && !empty($sections);
            $has_content  = trim(strip_tags((string) $post->post_content)) !== '';

            if (!$has_sections && !$has_content) {
                $should_redirect = true;
            }
        }
    }

    if ($should_redirect) {
        wp_safe_redirect(home_url('/'), 302);
        exit;
    }
});

// ---------------------------------------------------------------------------
// Duplicate-post row action (pages, projects, catalogs).
// ---------------------------------------------------------------------------
// Post types we add the Duplicate link to.
function wow_duplicate_post_types() {
    return ['page', 'wedding_project', 'project_catalog'];
}

// Add "Duplicate" link to the row actions on edit.php listings.
add_filter('post_row_actions', 'wow_duplicate_row_action', 10, 2);
add_filter('page_row_actions', 'wow_duplicate_row_action', 10, 2);
function wow_duplicate_row_action($actions, $post) {
    if (!current_user_can('edit_posts')) return $actions;
    if (!in_array($post->post_type, wow_duplicate_post_types(), true)) return $actions;
    $url = wp_nonce_url(
        admin_url('admin.php?action=wow_duplicate_post&post=' . $post->ID),
        'wow_duplicate_' . $post->ID
    );
    $actions['wow-duplicate'] = '<a href="' . esc_url($url) . '" title="Duplicate this item">Duplicate</a>';
    return $actions;
}

// "Duplicate" button on the post-edit screen toolbar (near Publish/Update).
add_action('post_submitbox_misc_actions', function () {
    global $post;
    if (!$post || !in_array($post->post_type, wow_duplicate_post_types(), true)) return;
    if (!current_user_can('edit_posts')) return;
    $url = wp_nonce_url(
        admin_url('admin.php?action=wow_duplicate_post&post=' . $post->ID),
        'wow_duplicate_' . $post->ID
    );
    ?>
    <div class="misc-pub-section" style="padding-top:10px;">
        <a href="<?php echo esc_url($url); ?>" class="button">Duplicate</a>
    </div>
    <?php
});

// Handler: deep-copies the post (postmeta + taxonomy terms + featured image)
// and redirects the editor to the new draft.
add_action('admin_action_wow_duplicate_post', function () {
    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
    if (!$post_id) wp_die('No post id supplied.');
    check_admin_referer('wow_duplicate_' . $post_id);
    if (!current_user_can('edit_posts')) wp_die('Insufficient permissions.');

    $post = get_post($post_id);
    if (!$post) wp_die('Post not found.');
    if (!in_array($post->post_type, wow_duplicate_post_types(), true)) wp_die('This post type cannot be duplicated.');

    $new_id = wp_insert_post([
        'post_type'      => $post->post_type,
        'post_title'     => $post->post_title . ' (Copy)',
        'post_content'   => $post->post_content,
        'post_excerpt'   => $post->post_excerpt,
        'post_status'    => 'draft',
        'post_author'    => get_current_user_id(),
        'post_parent'    => $post->post_parent,
        'menu_order'     => $post->menu_order,
        'comment_status' => $post->comment_status,
        'ping_status'    => $post->ping_status,
    ], true);
    if (is_wp_error($new_id)) wp_die('Duplicate failed: ' . $new_id->get_error_message());

    // Copy every postmeta row verbatim (ACF flexible content, thumbnail, etc).
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d",
        $post_id
    ));
    foreach ($rows as $r) {
        if ($r->meta_key === '_edit_lock' || $r->meta_key === '_edit_last') continue;
        $wpdb->insert($wpdb->postmeta, [
            'post_id'    => $new_id,
            'meta_key'   => $r->meta_key,
            'meta_value' => $r->meta_value,
        ]);
    }

    // Copy taxonomy terms.
    foreach (get_object_taxonomies($post->post_type) as $tax) {
        $terms = wp_get_object_terms($post_id, $tax, ['fields' => 'ids']);
        if (!is_wp_error($terms) && !empty($terms)) {
            wp_set_object_terms($new_id, $terms, $tax);
        }
    }

    wp_safe_redirect(admin_url('post.php?action=edit&post=' . $new_id));
    exit;
});

// Register ACF Options pages
function wow_register_acf_options() {
    if (!function_exists('acf_add_options_page')) return;

    acf_add_options_page([
        'page_title' => 'Header Settings',
        'menu_title' => 'Header',
        'menu_slug' => 'header-settings',
        'capability' => 'edit_posts',
        'icon_url' => 'dashicons-arrow-up-alt',
        'position' => 60,
    ]);

    acf_add_options_page([
        'page_title' => 'Footer Settings',
        'menu_title' => 'Footer',
        'menu_slug' => 'footer-settings',
        'capability' => 'edit_posts',
        'icon_url' => 'dashicons-arrow-down-alt',
        'position' => 61,
    ]);
}
add_action('acf/init', 'wow_register_acf_options');

// Register ACF fields
function wow_register_acf_fields() {
    if (!function_exists('acf_add_local_field_group')) return;

    // Header settings
    acf_add_local_field_group([
        'key' => 'group_header',
        'title' => 'Header',
        'fields' => [
            [
                'key' => 'field_header_logo',
                'label' => 'Logo',
                'name' => 'header_logo',
                'type' => 'image',
                'return_format' => 'url',
                'preview_size' => 'medium',
            ],
            [
                'key' => 'field_header_nav_items',
                'label' => 'Navigation Items',
                'name' => 'header_nav_items',
                'type' => 'repeater',
                'layout' => 'block',
                'button_label' => 'Add Nav Item',
                'sub_fields' => [
                    [
                        'key' => 'field_header_nav_title',
                        'label' => 'Title',
                        'name' => 'title',
                        'type' => 'text',
                    ],
                    [
                        'key' => 'field_header_nav_desc',
                        'label' => 'Description',
                        'name' => 'description',
                        'type' => 'textarea',
                        'rows' => 2,
                    ],
                    [
                        'key' => 'field_header_nav_link',
                        'label' => 'Link',
                        'name' => 'link',
                        'type' => 'text',
                    ],
                ],
            ],
            [
                'key' => 'field_header_phone',
                'label' => 'Phone',
                'name' => 'header_phone',
                'type' => 'text',
                'default_value' => '+48571286783',
            ],
            [
                'key' => 'field_header_email',
                'label' => 'Email',
                'name' => 'header_email',
                'type' => 'text',
                'default_value' => 'event@golden5here.com',
            ],
            [
                'key' => 'field_header_instagram',
                'label' => 'Instagram URL',
                'name' => 'header_instagram',
                'type' => 'url',
            ],
            [
                'key' => 'field_header_facebook',
                'label' => 'Facebook URL',
                'name' => 'header_facebook',
                'type' => 'url',
            ],
        ],
        'location' => [
            [
                [
                    'param' => 'options_page',
                    'operator' => '==',
                    'value' => 'header-settings',
                ],
            ],
        ],
    ]);

    // Footer settings
    acf_add_local_field_group([
        'key' => 'group_footer',
        'title' => 'Footer',
        'fields' => [
            [
                'key' => 'field_footer_title',
                'label' => 'Title',
                'name' => 'footer_title',
                'type' => 'text',
                'default_value' => "Let's turn your idea into something real",
            ],
            [
                'key' => 'field_footer_btn_text',
                'label' => 'Button Text',
                'name' => 'footer_btn_text',
                'type' => 'text',
                'default_value' => 'CONTACT US',
            ],
            [
                'key' => 'field_footer_btn_link',
                'label' => 'Button Link',
                'name' => 'footer_btn_link',
                'type' => 'url',
            ],
            [
                'key' => 'field_footer_phone',
                'label' => 'Phone',
                'name' => 'footer_phone',
                'type' => 'text',
                'default_value' => '+48571286783',
            ],
            [
                'key' => 'field_footer_email',
                'label' => 'Email',
                'name' => 'footer_email',
                'type' => 'text',
                'default_value' => 'event@golden5here.com',
            ],
            [
                'key' => 'field_footer_instagram',
                'label' => 'Instagram URL',
                'name' => 'footer_instagram',
                'type' => 'url',
            ],
            [
                'key' => 'field_footer_facebook',
                'label' => 'Facebook URL',
                'name' => 'footer_facebook',
                'type' => 'url',
            ],
        ],
        'location' => [
            [
                [
                    'param' => 'options_page',
                    'operator' => '==',
                    'value' => 'footer-settings',
                ],
            ],
        ],
    ]);

}
add_action('acf/init', 'wow_register_acf_fields');

// WOW diamond SVG shortcode
function wow_diamond_svg($atts) {
    $atts = shortcode_atts(['width' => '165', 'height' => '173'], $atts);
    $w = esc_attr($atts['width']);
    $h = esc_attr($atts['height']);
    return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 165 173" fill="none" xmlns="http://www.w3.org/2000/svg">
        <g filter="url(#filter0_d_413_18229)">
        <path d="M158.445 37.6865C161.063 40.3042 161.063 44.5484 158.445 47.1662L48.3007 157.31C45.683 159.928 41.4388 159.928 38.8211 157.31L6.43227 124.922C3.81456 122.304 3.81454 118.06 6.43227 115.442L116.577 5.29771C119.194 2.67999 123.438 2.68 126.056 5.29771L158.445 37.6865ZM18.9724 112.208C17.5042 110.739 15.1234 110.739 13.6553 112.208C12.1874 113.676 12.1879 116.056 13.6559 117.524C15.1241 118.991 17.5037 118.992 18.9717 117.524C20.4396 116.056 20.4399 113.676 18.9724 112.208ZM26.9473 120.183C25.4792 118.714 23.0991 118.714 21.6309 120.182C20.1628 121.65 20.1628 124.031 21.6309 125.499C23.0991 126.967 25.48 126.967 26.948 125.499C28.416 124.031 28.4151 121.651 26.9473 120.183ZM34.9223 128.158C33.4543 126.689 31.0741 126.689 29.6059 128.157C28.1378 129.625 28.1378 132.006 29.6059 133.474C31.0741 134.942 33.4543 134.941 34.9223 133.473C36.39 132.005 36.3899 129.626 34.9223 128.158ZM42.8973 136.132C41.4292 134.664 39.0483 134.664 37.5802 136.132C36.1124 137.601 36.1128 139.981 37.5809 141.449C39.049 142.916 41.4286 142.917 42.8966 141.449C44.3645 139.981 44.3648 137.601 42.8973 136.132ZM50.8723 144.107C49.4042 142.639 47.024 142.639 45.5559 144.107C44.0877 145.575 44.0877 147.956 45.5559 149.424C47.024 150.891 49.4043 150.891 50.8723 149.423C52.34 147.955 52.3398 145.576 50.8723 144.107ZM126.632 20.495C125.164 19.0273 122.784 19.0277 121.316 20.4957C119.848 21.9637 119.847 24.3441 121.315 25.8121C122.783 27.2801 125.164 27.2798 126.632 25.8121C128.1 24.3439 128.1 21.9631 126.632 20.495ZM118.658 12.5207C117.19 11.0527 114.809 11.0526 113.341 12.5207C111.873 13.9888 111.874 16.3691 113.341 17.8371C114.809 19.3048 117.189 19.3047 118.657 17.8371C120.125 16.3691 120.126 13.9889 118.658 12.5207ZM134.608 28.4706C133.14 27.0028 130.759 27.0021 129.291 28.47C127.824 29.9381 127.824 32.319 129.291 33.7871C130.759 35.255 133.14 35.2541 134.608 33.7864C136.076 32.3183 136.076 29.9387 134.608 28.4706ZM142.582 36.4449C141.114 34.9773 138.734 34.9776 137.266 36.4456C135.798 37.9137 135.798 40.2934 137.266 41.7614C138.734 43.2293 141.114 43.2296 142.582 41.762C144.05 40.2939 144.05 37.9131 142.582 36.4449ZM150.557 44.4199C149.089 42.9522 146.709 42.9526 145.241 44.4206C143.773 45.8887 143.773 48.2683 145.241 49.7363C146.709 51.2043 149.089 51.2046 150.557 49.737C152.025 48.2689 152.025 45.8881 150.557 44.4199Z" fill="#D090FF"/>
        <path d="M62.9399 79.2177L79.9065 105.906L76.9412 108.871L59.6688 98.0797C59.3631 97.8556 59.0065 97.6212 58.5988 97.3766C58.2116 97.1117 57.804 96.8263 57.376 96.5206C56.948 96.2149 56.4997 95.8888 56.0309 95.5424C55.5622 95.1959 55.1036 94.8596 54.6552 94.5336C54.8998 94.8189 55.1647 95.1653 55.4501 95.573C55.7354 95.9398 56.0411 96.3474 56.3672 96.7958C56.6729 97.2238 56.9786 97.6721 57.2843 98.1409C57.59 98.6096 57.8957 99.0784 58.2014 99.5471L69.0846 116.728L66.1498 119.663L39.4005 102.757L42.0907 100.067L58.3237 110.553C58.9555 110.981 59.5669 111.409 60.1579 111.837C60.749 112.224 61.3196 112.611 61.8699 112.998C62.3998 113.365 62.8991 113.722 63.3679 114.068C63.8366 114.415 64.2544 114.751 64.6212 115.077C64.234 114.567 63.8468 114.058 63.4596 113.548C63.0927 113.019 62.7157 112.478 62.3285 111.928C61.9616 111.358 61.5948 110.807 61.2279 110.277C60.8814 109.727 60.535 109.197 60.1885 108.688L49.8862 92.2713L52.4236 89.734L68.8706 100.006C69.4004 100.332 69.9303 100.678 70.4602 101.045C70.9697 101.392 71.4894 101.748 72.0193 102.115C72.5492 102.482 73.0791 102.869 73.609 103.277C74.1389 103.644 74.679 104.041 75.2292 104.469C74.679 103.756 74.1389 103.053 73.609 102.36C73.0995 101.646 72.6002 100.943 72.111 100.25C71.6219 99.5166 71.1634 98.8134 70.7354 98.1409L60.2802 81.8773L62.9399 79.2177ZM91.1379 72.7859C92.7479 74.396 94.0828 76.0366 95.1426 77.7078C96.2024 79.379 96.9157 81.0502 97.2826 82.7214C97.6698 84.3722 97.6596 85.972 97.252 87.5209C96.824 89.0495 95.9273 90.4965 94.5618 91.862C93.1555 93.2682 91.6678 94.1853 90.0985 94.6133C88.5496 95.0209 86.9395 95.0413 85.2683 94.6745C83.6175 94.2872 81.9565 93.5637 80.2853 92.504C78.6141 91.4034 76.9837 90.0583 75.394 88.4686C72.9891 86.0637 71.2466 83.7506 70.1665 81.5291C69.0863 79.2669 68.6991 77.1269 69.0048 75.1093C69.3309 73.0713 70.3703 71.1759 72.123 69.4232C73.9368 67.6093 75.9035 66.6209 78.0231 66.4578C80.163 66.2744 82.3539 66.7533 84.5958 67.8946C86.8172 69.0156 88.9979 70.646 91.1379 72.7859ZM78.176 85.7479C80.0917 87.6636 81.8954 89.1004 83.5869 90.0583C85.2785 90.9754 86.8478 91.4034 88.2948 91.3423C89.7418 91.2811 91.036 90.6799 92.1773 89.5386C93.3186 88.3973 93.9198 87.1235 93.9809 85.7173C94.0625 84.2907 93.6243 82.7316 92.6664 81.04C91.7289 79.328 90.2921 77.504 88.356 75.5678C85.4619 72.6738 82.8533 70.9007 80.5299 70.2486C78.2065 69.5556 76.1889 70.0651 74.4769 71.7771C73.3152 72.9388 72.6834 74.2431 72.5815 75.6901C72.5 77.1168 72.9382 78.6759 73.8961 80.3674C74.8336 82.0386 76.2602 83.8321 78.176 85.7479ZM105.452 36.7055L122.419 63.3936L119.453 66.3589L102.181 55.5675C101.875 55.3433 101.519 55.109 101.111 54.8644C100.724 54.5995 100.316 54.3141 99.8882 54.0084C99.4602 53.7027 99.0119 53.3766 98.5431 53.0302C98.0744 52.6837 97.6158 52.3474 97.1674 52.0213C97.412 52.3067 97.677 52.6531 97.9623 53.0607C98.2476 53.4276 98.5533 53.8352 98.8794 54.2836C99.1851 54.7115 99.4908 55.1599 99.7965 55.6287C100.102 56.0974 100.408 56.5662 100.714 57.0349L111.597 74.2156L108.662 77.1504L81.9127 60.2448L84.6029 57.5546L100.836 68.0403C101.468 68.4683 102.079 68.8963 102.67 69.3243C103.261 69.7115 103.832 70.0987 104.382 70.486C104.912 70.8528 105.411 71.2095 105.88 71.5559C106.349 71.9024 106.767 72.2387 107.133 72.5648C106.746 72.0553 106.359 71.5457 105.972 71.0362C105.605 70.5063 105.228 69.9663 104.841 69.416C104.474 68.8453 104.107 68.2951 103.74 67.7652C103.394 67.2149 103.047 66.685 102.701 66.1755L92.3984 49.7591L94.9358 47.2218L111.383 57.4935C111.913 57.8196 112.443 58.166 112.972 58.5329C113.482 58.8793 114.002 59.236 114.532 59.6028C115.061 59.9697 115.591 60.3569 116.121 60.7645C116.651 61.1314 117.191 61.5288 117.741 61.9568C117.191 61.2435 116.651 60.5403 116.121 59.8474C115.612 59.1341 115.112 58.431 114.623 57.738C114.134 57.0043 113.676 56.3012 113.248 55.6287L102.792 39.3651L105.452 36.7055Z" fill="black"/>
        </g>
        <defs>
        <filter id="filter0_d_413_18229" x="4.76837e-06" y="3.33442" width="164.877" height="169.346" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
        <feFlood flood-opacity="0" result="BackgroundImageFix"/>
        <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
        <feOffset dy="8.93749"/>
        <feGaussianBlur stdDeviation="2.23437"/>
        <feComposite in2="hardAlpha" operator="out"/>
        <feColorMatrix type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0"/>
        <feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow_413_18229"/>
        <feBlend mode="normal" in="SourceGraphic" in2="effect1_dropShadow_413_18229" result="shape"/>
        </filter>
        </defs>
    </svg>';
}
add_shortcode('wow_diamond', 'wow_diamond_svg');

// Tools -> Fix URL Slugs (repairs '-2' suffixed translation slugs)
require_once get_template_directory() . '/inc/fix-translation-slugs.php';
