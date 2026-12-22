<?php
/**
 * Blog: /blog/ (list) and /blog/<post-slug>/ (single post); /ru/blog/… for
 * Russian through Polylang.
 *
 * WOW_BLOG_PUBLIC: who sees the blog. false = logged-in editors only: everyone
 * else gets a 404 on every blog URL, and posts are kept out of the feeds and
 * the public REST API.
 * WOW_BLOG_INDEX: whether search engines may list it. false = the pages carry
 * noindex and stay out of the sitemap. Set it to true when the first real
 * articles are published and the test one is gone.
 */

const WOW_BLOG_PUBLIC = true;
const WOW_BLOG_INDEX  = false;
const WOW_BLOG_SLUG   = 'blog';
const WOW_BLOG_REWRITE_VERSION = '1';

/** Who may see the blog right now. */
function wow_blog_visible() {
    return WOW_BLOG_PUBLIC || current_user_can('edit_posts');
}

/** May search engines list the blog? */
function wow_blog_indexed() {
    return WOW_BLOG_PUBLIC && WOW_BLOG_INDEX;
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
    $q->set('posts_per_page', 6); // the cards; the newest article stands above them, see below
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

// The first page shows the newest article large and six cards under it, every
// next page six more cards. The large one is not part of the count.
add_filter('post_limits', function ($limits, $q) {
    if (is_admin() || !$q->is_main_query() || !$q->get('wow_blog') || $q->is_feed()) return $limits;
    $per  = (int) $q->get('posts_per_page');
    $page = max(1, (int) $q->get('paged'));
    return $page === 1 ? 'LIMIT 0, ' . ($per + 1) : 'LIMIT ' . (($page - 1) * $per + 1) . ', ' . $per;
}, 10, 2);
add_filter('found_posts', function ($found, $q) {
    if (is_admin() || !$q->is_main_query() || !$q->get('wow_blog') || $q->is_feed()) return $found;
    return max(0, (int) $found - 1);
}, 10, 2);

// "Keep reading" and other secondary post lists: current language only.
function wow_blog_lang_args(array $args) {
    if (function_exists('pll_current_language') && pll_current_language()) $args['lang'] = pll_current_language();
    return $args;
}

// Language switcher / hreflang on the list page: /blog/ <-> /ru/blog/.
add_filter('pll_translation_url', function ($url, $lang) {
    return wow_is_blog_list() ? wow_blog_url($lang) : $url;
}, 10, 2);

/* ---------- visibility ---------- */

add_action('template_redirect', function () {
    if (!wow_is_blog_view()) return;
    // Visitors get the list and the articles. Category, tag, author and date
    // pages are linked from nowhere, and the author address shows the login name.
    $archive = !wow_is_blog_list() && (is_category() || is_tag() || is_author() || is_date());
    if (wow_blog_visible() && (!$archive || current_user_can('edit_posts'))) return;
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
    if (!wow_blog_indexed() && wow_is_blog_view()) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
    }
    return $robots;
}, 99);
add_filter('wpseo_robots', function ($robots) {
    return (!wow_blog_indexed() && wow_is_blog_view()) ? 'noindex, nofollow' : $robots;
}, 99);

add_filter('wpseo_sitemap_exclude_post_type', function ($exclude, $type) {
    return (!wow_blog_indexed() && $type === 'post') ? true : $exclude;
}, 10, 2);
add_filter('wpseo_sitemap_exclude_taxonomy', function ($exclude, $tax) {
    return (!wow_blog_indexed() && in_array($tax, ['category', 'post_tag', 'post_format'], true)) ? true : $exclude;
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
    if (wow_is_blog_list() && !is_404()) $parts['title'] = esc_html(wow_blog_setting_text('list_title'));
    return $parts;
});

add_filter('template_include', function ($template) {
    if (wow_is_blog_list() || is_category() || is_tag() || is_author() || is_date()) {
        $t = locate_template('blog-archive.php');
        if ($t && !is_404()) return $t;
    }
    return $template;
}, 20);

/** "Load more" on the list: adds the cards of the next page; without JavaScript it is a plain link to that page. */
function wow_blog_more_script() {
    if (!wow_is_blog_list() || is_404()) return;
    ?>
<script>
(function () {
    var button = document.querySelector('.blog-load-more');
    var grid = document.querySelector('.blog-list .blog-grid');
    if (!button || !grid || !window.fetch) return;
    button.addEventListener('click', function (e) {
        if (e.button || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        if (button.getAttribute('aria-busy') === 'true') return;
        button.setAttribute('aria-busy', 'true');
        fetch(button.href, { credentials: 'same-origin' }).then(function (r) {
            if (!r.ok) throw new Error(r.status);
            return r.text();
        }).then(function (html) {
            var page = new DOMParser().parseFromString(html, 'text/html');
            var cards = page.querySelectorAll('.blog-list .blog-card');
            if (!cards.length) throw new Error('no cards');
            cards.forEach(function (card) { grid.appendChild(document.importNode(card, true)); });
            var to = document.querySelector('.blog-count-to');
            var newTo = page.querySelector('.blog-count-to');
            if (to && newTo) to.textContent = newTo.textContent;
            grid.children[grid.children.length - cards.length].focus({ preventScroll: true });
            var next = page.querySelector('.blog-load-more');
            if (next) button.href = next.getAttribute('href'); else button.remove();
            button.removeAttribute('aria-busy');
        }).catch(function () { window.location.href = button.href; });
    });
})();
</script>
    <?php
}
add_action('wp_footer', 'wow_blog_more_script', 99);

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

/* ---------- blocks between the paragraphs ---------- */

/**
 * Top-level elements of the post HTML as [tag, start, end] offsets. Anything
 * inside a quote, list, table, figure or group belongs to its outer element.
 */
function wow_blog_elements($html, $tags) {
    preg_match_all('~<(/?)(' . $tags . ')\b[^>]*>~i', $html, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $elements = [];
    $open = []; // [tag, start], outermost first
    foreach ($found as $m) {
        $tag = strtolower($m[2][0]);
        $pos = $m[0][1];
        if ($m[1][0] === '') {
            // a paragraph without </p> ends where the next element starts
            if ($open && end($open)[0] === 'p') {
                $p = array_pop($open);
                if (!$open) $elements[] = ['p', $p[1], $pos];
            }
            $open[] = [$tag, $pos];
            continue;
        }
        if (!in_array($tag, array_column($open, 0), true)) continue;
        do { $last = array_pop($open); } while ($last[0] !== $tag);
        if (!$open) $elements[] = [$last[0], $last[1], $pos + strlen($m[0][0])];
    }
    if ($open && $open[0][0] === 'p') $elements[] = ['p', $open[0][1], strlen($html)];
    return $elements;
}

/**
 * Put the shared blocks between the paragraphs of an article, so the article
 * itself can be plain text. $blocks: [['after' => 3, 'html' => '…'], …].
 *
 * A block stands after the given paragraph, or after the last one when the
 * article is shorter. Only top-level paragraphs with text count; headings,
 * lists, quotes and figures do not. "We offer:" is not torn from its list.
 */
function wow_blog_place_blocks($html, $blocks) {
    $tags  = 'p|h[1-6]|ul|ol|dl|table|blockquote|figure|details|pre';
    $boxes = '|div|section|article|aside|main|header|footer|form';
    $points = [];
    // second pass: the whole article may sit inside one <div> or <article>
    foreach ([$tags . $boxes, $tags] as $set) {
        $elements = wow_blog_elements($html, $set);
        foreach ($elements as $i => $el) {
            if ($el[0] !== 'p') continue;
            $text = trim(str_replace("\xC2\xA0", ' ', html_entity_decode(wp_strip_all_tags(substr($html, $el[1], $el[2] - $el[1])), ENT_QUOTES, 'UTF-8')));
            if ($text === '') continue;
            $next = $elements[$i + 1] ?? null;
            $points[] = (substr($text, -1) === ':' && $next && in_array($next[0], ['ul', 'ol', 'dl', 'table'], true)) ? $next[2] : $el[2];
        }
        if ($points) break;
    }

    $blocks = array_filter($blocks, function ($block) { return $block['html'] !== ''; });
    usort($blocks, function ($a, $b) { return $a['after'] <=> $b['after']; });
    $insert = [];
    foreach ($blocks as $block) {
        $pos = $points ? $points[min(max(1, (int) $block['after']), count($points)) - 1] : strlen($html);
        $insert[$pos] = ($insert[$pos] ?? '') . $block['html'];
    }
    krsort($insert);
    foreach ($insert as $pos => $add) $html = substr_replace($html, $add, $pos, 0);
    return $html;
}

/** Mux video, rendered with the same block as on the home page. */
function wow_blog_mux_video($row) {
    set_query_var('wow_current_section', $row);
    ob_start();
    get_template_part('template-parts/sections/block', 'video');
    $html = trim(ob_get_clean());
    set_query_var('wow_current_section', '');
    return '<div class="blog-home-video">' . $html . '</div>';
}

/** A YouTube or Vimeo link as a player; empty when the service is unknown. */
function wow_blog_player($url) {
    global $wp_embed;
    if (!$url || !$wp_embed) return '';
    // [embed] keeps the answer of the service with the post, no request on every view
    $html = (string) $wp_embed->run_shortcode('[embed]' . esc_url_raw($url) . '[/embed]');
    return stripos($html, '<iframe') === false ? '' : '<div class="blog-player">' . wow_blog_video_covers($html) . '</div>';
}

/**
 * The video for the articles (Post Settings -> Video): the one of the home page
 * ("Video Section" block), so replacing it there replaces it in every article,
 * or another one. Empty when there is no video.
 */
function wow_blog_shared_video() {
    if (!wow_blog_setting('video_show')) return '';
    if (wow_blog_setting('video_source') === 'own') {
        $video = trim((string) wow_blog_setting('video_link'));
        if (preg_match('~^https?://~i', $video)) return wow_blog_player($video);
        return preg_match('~^\w{10,}$~', $video) ? wow_blog_mux_video(['video_section_file' => $video]) : '';
    }
    $home = (int) get_option('page_on_front');
    if ($home && function_exists('pll_get_post')) $home = (int) (pll_get_post($home) ?: $home);
    if (!$home || !function_exists('get_field')) return '';
    foreach ((array) get_field('page_sections', $home) as $row) {
        if (($row['acf_fc_layout'] ?? '') === 'video' && !empty($row['video_section_file'])) return wow_blog_mux_video($row);
    }
    return '';
}

/** The photo for the articles (Post Settings -> Photo), the same in all of them. Empty when none is chosen. */
function wow_blog_shared_photo() {
    $id = wow_blog_setting('photo_show') ? (int) wow_blog_setting('photo_image') : 0;
    if (!$id) return '';
    $img = wp_get_attachment_image($id, 'full', false, [
        'loading' => 'lazy',
        'sizes'   => '(max-width: 800px) 100vw, 760px',
        // not the photo's own text: it names one event and place, the photo stands in articles about others
        'alt'     => wow_blog_t('Event by Golden5Event', 'Мероприятие Golden5Event'),
    ]);
    return $img ? '<figure class="blog-photo">' . $img . '</figure>' : '';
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
                'instructions' => 'The card in this article links here (e.g. Wedding in Monaco). Empty: the page from Posts -> Post Settings.',
            ],
            [
                'key' => 'field_blog_cta_tags', 'label' => 'Card tags', 'name' => 'blog_cta_tags', 'type' => 'text',
                'instructions' => 'Comma separated, e.g. Weddings, Private, Corporate. Empty: the tags from Posts -> Post Settings.',
            ],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'post']]],
        'position' => 'side',
    ]);
});
