<?php
/**
 * Blog: /blog/ (list) and /blog/<post-slug>/ (single post); /ru/blog/… for
 * Russian through Polylang.
 *
 * While the blog is being prepared it is visible to logged-in editors only
 * (WOW_BLOG_PUBLIC = false): everyone else, search engines included, gets a
 * 404 on every blog URL; posts are also kept out of the sitemap, the feeds and
 * the public REST API, and the pages carry noindex. Flip the constant to open
 * the blog.
 */

const WOW_BLOG_PUBLIC = false;
const WOW_BLOG_SLUG   = 'blog';
const WOW_BLOG_REWRITE_VERSION = '1';

/** Who may see the blog right now. */
function wow_blog_visible() {
    return WOW_BLOG_PUBLIC || current_user_can('edit_posts');
}

/** English or Russian text depending on the current language. */
function wow_blog_t($en, $ru) {
    return function_exists('pll_current_language') && pll_current_language() === 'ru' ? $ru : $en;
}

/** The blog list URL in the current (or given) language. */
function wow_blog_url($lang = '') {
    $base = function_exists('wow_lang_home') ? wow_lang_home($lang) : home_url('/');
    return trailingslashit($base) . WOW_BLOG_SLUG . '/';
}

/** True on the blog list page (/blog/, /blog/page/N/). */
function wow_is_blog_list() {
    return (bool) get_query_var('wow_blog');
}

/** True on any blog view: list, single post, post category / tag / author / date archive. */
function wow_is_blog_view() {
    return wow_is_blog_list() || is_singular('post') || is_category() || is_tag()
        || is_author() || is_date() || (is_feed() && !is_comment_feed() && !get_query_var('post_type'));
}

/* ---------- URLs ---------- */

add_filter('query_vars', function ($vars) {
    $vars[] = 'wow_blog';
    return $vars;
});

add_action('init', function () {
    // /blog/<slug>/ for posts. A permastruct of its own (instead of changing the
    // site-wide permalink structure) leaves every other URL untouched; Polylang
    // adds the /ru/ variant because the rule set is passed through pll_rewrite_rules.
    add_permastruct('wow_blog_post', WOW_BLOG_SLUG . '/%postname%', [
        'with_front' => false, 'ep_mask' => EP_PERMALINK, 'paged' => false, 'feed' => false,
        'forcomments' => false, 'walk_dirs' => false, 'endpoints' => false,
    ]);
});

// The list rules (/blog/, /blog/page/N/) join the same rule group, so Polylang
// gives them the /ru/ variant as well; they come first so "page" is not read
// as a post slug.
add_filter('wow_blog_post_rewrite_rules', function ($rules) {
    return array_merge([
        WOW_BLOG_SLUG . '/page/([0-9]{1,})/?$' => 'index.php?wow_blog=1&paged=$matches[1]',
        WOW_BLOG_SLUG . '/?$'                  => 'index.php?wow_blog=1',
    ], $rules);
});
add_filter('pll_rewrite_rules', function ($types) {
    $types[] = 'wow_blog_post';
    return $types;
});

add_filter('pre_post_link', function ($permalink, $post) {
    return ($post instanceof WP_Post && $post->post_type === 'post') ? '/' . WOW_BLOG_SLUG . '/%postname%/' : $permalink;
}, 10, 2);

// Rules change with this file: flush once per version, late enough for
// Polylang's rewrite filters to be in place.
add_action('wp_loaded', function () {
    if (get_option('wow_blog_rewrite_version') === WOW_BLOG_REWRITE_VERSION) return;
    flush_rewrite_rules(false);
    update_option('wow_blog_rewrite_version', WOW_BLOG_REWRITE_VERSION, true);
}, 99);

add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->get('wow_blog')) return;
    $q->set('post_type', 'post');
    $q->set('posts_per_page', 9);
    $q->set('ignore_sticky_posts', true);
    // Only the posts of the page language (/blog/ English, /ru/blog/ Russian).
    // Taken from Polylang, not from the matched rule: home_url() is /ru/ on
    // Russian pages, so WP matches /ru/blog/ against the English rule (lang=en).
    $lang = function_exists('pll_current_language') ? (string) pll_current_language() : '';
    if ($lang) {
        $q->set('lang', $lang);
        $q->set('tax_query', [['taxonomy' => 'language', 'field' => 'slug', 'terms' => [$lang]]]);
    }
});

// "Keep reading" and other secondary post lists: current language only.
function wow_blog_lang_args(array $args) {
    if (function_exists('pll_current_language') && pll_current_language()) $args['lang'] = pll_current_language();
    return $args;
}

// Language switcher / hreflang on the list page: /blog/ <-> /ru/blog/.
add_filter('pll_translation_url', function ($url, $lang) {
    return wow_is_blog_list() ? wow_blog_url($lang) : $url;
}, 10, 2);

/* ---------- visibility while the blog is closed ---------- */

add_action('template_redirect', function () {
    if (!wow_is_blog_view() || wow_blog_visible()) return;
    global $wp_query;
    $wp_query->set_404();
    // set_404() keeps the found posts: <post>/embed/ and ?feed=rss2&p=<id> would still print them
    $wp_query->posts = [];
    $wp_query->post_count = $wp_query->found_posts = 0;
    $wp_query->post = null;
    remove_action('template_redirect', 'redirect_canonical'); // /?p=<id> would redirect to the post address
    status_header(404);
    nocache_headers();
}, 0);

add_filter('wp_robots', function ($robots) {
    if (!WOW_BLOG_PUBLIC && wow_is_blog_view()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }
    return $robots;
}, 99);
add_filter('wpseo_robots', function ($robots) {
    return (!WOW_BLOG_PUBLIC && wow_is_blog_view()) ? 'noindex, nofollow' : $robots;
}, 99);

add_filter('wpseo_sitemap_exclude_post_type', function ($exclude, $type) {
    return (!WOW_BLOG_PUBLIC && $type === 'post') ? true : $exclude;
}, 10, 2);
add_filter('wpseo_sitemap_exclude_taxonomy', function ($exclude, $tax) {
    return (!WOW_BLOG_PUBLIC && in_array($tax, ['category', 'post_tag', 'post_format'], true)) ? true : $exclude;
}, 10, 2);

add_filter('rest_pre_dispatch', function ($result, $server, $request) {
    if (WOW_BLOG_PUBLIC || current_user_can('edit_posts')) return $result;
    $route = (string) $request->get_route();
    // Yoast's get_head answers with the title and description of any address.
    // WordPress matches REST routes in any letter case, hence stripos().
    foreach (['/wp/v2/posts', '/wp/v2/categories', '/wp/v2/tags', '/yoast/v1/get_head'] as $closed) {
        if (stripos($route, $closed) === 0) {
            return new WP_Error('rest_no_route', 'No route was found matching the URL and request method.', ['status' => 404]);
        }
    }
    return $result;
}, 10, 3);

// REST search (/wp/v2/search): no posts or post categories / tags for visitors.
add_filter('rest_post_search_query', function ($args) {
    if (wow_blog_visible()) return $args;
    $args['post_type'] = array_values(array_diff((array) $args['post_type'], ['post']));
    if (!$args['post_type']) $args['post__in'] = [0];
    return $args;
});
add_filter('rest_term_search_query', function ($args) {
    if (wow_blog_visible()) return $args;
    $args['taxonomy'] = array_values(array_diff((array) $args['taxonomy'], ['category', 'post_tag', 'post_format']));
    if (!$args['taxonomy']) $args['include'] = [0];
    return $args;
});

// oEmbed (/oembed/1.0/embed?url=…) would answer with the post title.
add_filter('oembed_request_post_id', function ($post_id) {
    return (!wow_blog_visible() && get_post_type($post_id) === 'post') ? 0 : $post_id;
});

// Feeds list posts too: empty them while the blog is closed.
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_feed() || $q->is_comment_feed() || wow_blog_visible()) return;
    $type = $q->get('post_type');
    if (!$type || $type === 'post' || (is_array($type) && in_array('post', $type, true))) $q->set('post__in', [0]);
});

// No feed links in <head> while closed.
add_action('after_setup_theme', function () {
    if (!WOW_BLOG_PUBLIC) remove_theme_support('automatic-feed-links');
}, 20);

/* ---------- templates ---------- */

// Browser tab title of the list: Polylang makes the page look like a language
// archive, so it was "English – Golden5Event".
add_filter('document_title_parts', function ($parts) {
    if (wow_is_blog_list() && !is_404()) $parts['title'] = wow_blog_t('Blog', 'Блог');
    return $parts;
});

add_filter('template_include', function ($template) {
    if (wow_is_blog_list() || is_category() || is_tag() || is_author() || is_date()) {
        $t = locate_template('blog-archive.php');
        if ($t && !is_404()) return $t;
    }
    return $template;
}, 20);

add_filter('body_class', function ($classes) {
    if (wow_is_blog_view()) $classes[] = 'wow-blog';
    return $classes;
});

/** Card image for a post: featured image, else the first image in the content. */
function wow_blog_thumb($post_id, $size = 'large') {
    $id = (int) get_post_thumbnail_id($post_id);
    if (!$id && preg_match('/wp-image-(\d+)/', (string) get_post_field('post_content', $post_id), $m)) $id = (int) $m[1];
    return $id ? wp_get_attachment_image($id, $size, false, [
        'loading' => 'lazy',
        'alt'     => wow_alt(get_post_meta($id, '_wp_attachment_image_alt', true), get_the_title($post_id)),
    ]) : '';
}

/** Short summary for cards. */
function wow_blog_excerpt($post_id, $words = 26) {
    if (has_excerpt($post_id)) {
        $text = get_the_excerpt($post_id);
    } else {
        // a space between blocks, or "…a sentence.Heading" runs together
        $html = preg_replace('~<(/?(p|h[1-6]|li|ul|ol|div|figure|blockquote)\b[^>]*|br\s*/?)>~i', ' ', strip_shortcodes((string) get_post_field('post_content', $post_id)));
        $text = wp_strip_all_tags($html);
    }
    return wp_trim_words($text, $words, '…');
}

/** True when position $pos of the post HTML is inside a quote, list, table, figure or div. */
function wow_blog_is_nested($html, $pos) {
    $before = substr($html, 0, $pos);
    foreach (['blockquote', 'ul', 'ol', 'table', 'figure', 'div'] as $tag) {
        $opened = preg_match_all('~<' . $tag . '\b~i', $before);
        $closed = preg_match_all('~</' . $tag . '\s*>~i', $before);
        if ($opened > $closed) return true;
    }
    return false;
}

/**
 * Put $insert right after the first top-level paragraph of the post HTML (not
 * one inside a quote, list, table or figure). No such paragraph: put it first.
 */
function wow_blog_insert_after_first_paragraph($html, $insert) {
    $offset = 0;
    while (($pos = stripos($html, '</p>', $offset)) !== false) {
        if (!wow_blog_is_nested($html, $pos)) return substr_replace($html, $insert, $pos + 4, 0);
        $offset = $pos + 4;
    }
    return $insert . $html;
}

/** Put $insert before the second top-level H2 (after the first section). Fewer H2s: put it last. */
function wow_blog_insert_before_second_heading($html, $insert) {
    preg_match_all('~<h2\b~i', $html, $found, PREG_OFFSET_CAPTURE);
    $seen = 0;
    foreach ($found[0] as $h2) {
        if (wow_blog_is_nested($html, $h2[1])) continue;
        if (++$seen === 2) return substr_replace($html, $insert, $h2[1], 0);
    }
    return $html . $insert;
}

/**
 * The video of the home page ("Video Section" block) for the articles: the same
 * block is rendered here, so replacing the video on the home page replaces it
 * in every article. Empty when the home page has no such video.
 */
function wow_blog_home_video() {
    $home = (int) get_option('page_on_front');
    if ($home && function_exists('pll_get_post')) $home = (int) (pll_get_post($home) ?: $home);
    if (!$home || !function_exists('get_field')) return '';
    foreach ((array) get_field('page_sections', $home) as $row) {
        if (($row['acf_fc_layout'] ?? '') !== 'video' || empty($row['video_section_file'])) continue;
        set_query_var('wow_current_section', $row);
        ob_start();
        get_template_part('template-parts/sections/block', 'video');
        $html = trim(ob_get_clean());
        set_query_var('wow_current_section', '');
        return '<div class="blog-home-video">' . $html . '</div>';
    }
    return '';
}

/* ---------- article links and videos ---------- */

// The must-use Polylang glue (dr-golden5-i18n.php) expects a post ID on
// post_link, but WordPress passes the post object there: a PHP warning for
// every article link. An article is never the front page, so it is not needed.
remove_filter('post_link', 'golden5_fix_front_translation_link', 99);

/**
 * YouTube players in an article start as a cover photo with a play button; the
 * player itself loads on click (wow_blog_video_script). Without JavaScript the
 * cover is a plain link to the video. Playlists keep the normal player.
 */
function wow_blog_video_covers($html) {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) return $html;
    $pattern = '~<iframe\b[^>]*\ssrc=(["\'])((?:https?:)?//(?:www\.)?youtube(?:-nocookie)?\.com/embed/(?!videoseries)([\w-]{11})(?:\?[^"\']*)?)\1[^>]*>\s*</iframe>~i';
    $out = preg_replace_callback($pattern, function ($m) {
        $embed = add_query_arg('autoplay', '1', html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
        $title = preg_match('~\stitle=(["\'])(.*?)\1~i', $m[0], $t) ? html_entity_decode($t[2], ENT_QUOTES, 'UTF-8') : '';
        $label = wow_blog_t('Play video', 'Смотреть видео') . ($title !== '' ? ': ' . $title : '');
        return '<a class="blog-video" href="' . esc_url('https://www.youtube.com/watch?v=' . $m[3]) . '" data-embed="' . esc_url($embed) . '" data-title="' . esc_attr($title) . '" target="_blank" rel="noopener" aria-label="' . esc_attr($label) . '">'
            . '<img class="blog-video-cover" src="' . esc_url('https://i.ytimg.com/vi/' . $m[3] . '/maxresdefault.jpg') . '" data-fallback="' . esc_url('https://i.ytimg.com/vi/' . $m[3] . '/hqdefault.jpg') . '" alt="" loading="lazy">'
            . '<span class="blog-video-play"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7 4.5v15a1 1 0 0 0 1.53.85l12-7.5a1 1 0 0 0 0-1.7l-12-7.5A1 1 0 0 0 7 4.5Z"/></svg></span>'
            . '</a>';
    }, $html);
    return $out === null ? $html : $out;
}
add_filter('the_content', 'wow_blog_video_covers', 20);

function wow_blog_video_script() {
    if (!is_singular('post') || is_404()) return;
    ?>
<script>
(function () {
    // no HD cover for this video: YouTube answers with a 120px grey stub
    document.querySelectorAll('.blog-video-cover').forEach(function (img) {
        function check() {
            if (img.naturalWidth > 120 || img.src === img.dataset.fallback) return;
            img.src = img.dataset.fallback;
        }
        img.addEventListener('load', check);
        img.addEventListener('error', check);
        if (img.complete && img.naturalWidth) check();
    });
    document.addEventListener('click', function (e) {
        var cover = e.target.closest ? e.target.closest('a.blog-video') : null;
        if (!cover || e.button || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        var player = document.createElement('iframe');
        player.title = cover.dataset.title;
        player.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        player.referrerPolicy = 'strict-origin-when-cross-origin';
        player.allowFullscreen = true;
        player.src = cover.dataset.embed;
        cover.replaceWith(player);
        player.focus();
    });
})();
</script>
    <?php
}
add_action('wp_footer', 'wow_blog_video_script', 99);

/* ---------- post fields: the service the article points readers to ---------- */

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) return;
    acf_add_local_field_group([
        'key'    => 'group_blog_post',
        'title'  => 'Blog: call to action',
        'fields' => [
            [
                'key' => 'field_blog_cta_page', 'label' => 'Related service page', 'name' => 'blog_cta_page',
                'type' => 'post_object', 'post_type' => ['project_catalog'], 'return_format' => 'id', 'allow_null' => 1, 'ui' => 1,
                'instructions' => 'The card under the article links here (e.g. Wedding in Monaco). Leave empty to link to WhatsApp.',
            ],
            [
                'key' => 'field_blog_cta_tags', 'label' => 'Card tags', 'name' => 'blog_cta_tags', 'type' => 'text',
                'instructions' => 'Optional, comma separated, e.g. Weddings, Private, Corporate',
            ],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'post']]],
        'position' => 'side',
    ]);
});
