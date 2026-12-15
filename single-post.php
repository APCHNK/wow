<?php
/**
 * Single blog post: /blog/<slug>/.
 * Same structure as the reference news post: breadcrumbs and H1, byline, the
 * article, a contact block, a link back to the blog, then three more articles.
 * The article is plain text: the service card (after paragraph 1), the video
 * (after 3) and the music player (after 5) are added here, see Posts -> Post
 * Settings.
 */
get_header();

$wa_url   = 'https://wa.me/' . preg_replace('/\D/', '', (string) wow_blog_setting('whatsapp'));
$phone    = get_field('footer_phone', 'option') ?: '+34658574201';
$email    = get_field('footer_email', 'option') ?: 'info@golden5event.com';
$avatar   = get_site_icon_url(96) ?: home_url('/apple-touch-icon.png');
$arrow    = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none" aria-hidden="true"><path d="M0.707031 0.707092L7.70703 7.70709L0.707031 14.7071" stroke="black" stroke-width="2"/></svg>';
$go_icon  = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$wa_icon  = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>';

while (have_posts()) : the_post();
    $post_id  = get_the_ID();
    $cta_page = (int) (get_field('blog_cta_page', $post_id) ?: wow_blog_setting('card_page'));
    if ($cta_page && function_exists('pll_get_post')) $cta_page = (int) (pll_get_post($cta_page) ?: $cta_page);
    if ($cta_page && get_post_status($cta_page) !== 'publish') $cta_page = 0;
    $cta_tags = array_filter(array_map('trim', explode(',', (string) (get_field('blog_cta_tags', $post_id) ?: wow_blog_setting('card_tags')))));

    // card photo: the service page's banner, else the post's own image
    $cta_img = '';
    if ($cta_page) {
        foreach ((array) get_field('category_sections', $cta_page) as $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'archive_hero' || empty($row['archive_hero_image'])) continue;
            $img = $row['archive_hero_image'];
            $img_id = is_array($img) ? (int) ($img['ID'] ?? 0) : (is_numeric($img) ? (int) $img : attachment_url_to_postid((string) $img));
            if ($img_id) $cta_img = wp_get_attachment_image($img_id, 'thumbnail', false, ['loading' => 'lazy', 'alt' => '']);
            break;
        }
    }
    if (!$cta_img) $cta_img = wow_blog_thumb($post_id, 'thumbnail');

    $cta_name = $cta_page ? get_the_title($cta_page) : wow_blog_t('Talk to Golden5Event on WhatsApp', 'Напишите Golden5Event в WhatsApp');
    $contacts_title = $cta_page
        ? str_replace('{service}', get_the_title($cta_page), wow_blog_setting_text('contacts_service'))
        : wow_blog_setting_text('contacts_general');

    ob_start(); ?>
<a class="blog-cta" href="<?php echo esc_url($cta_page ? get_permalink($cta_page) : $wa_url); ?>">
    <span class="blog-cta-img<?php echo $cta_img ? '' : ' blog-cta-img--empty'; ?>"><?php echo $cta_img; ?></span>
    <span class="blog-cta-body">
        <span class="blog-cta-eyebrow"><?php echo esc_html(wow_blog_setting_text('card_caption')); ?></span>
        <span class="blog-cta-name"><?php echo esc_html($cta_name); ?></span>
        <?php if ($cta_tags) : ?>
        <span class="blog-cta-tags"><?php foreach ($cta_tags as $tag) echo '<span>#' . esc_html($tag) . '</span>'; ?></span>
        <?php endif; ?>
    </span>
    <span class="blog-cta-go"><?php echo $go_icon; ?></span>
</a>
<?php
    $cta_html = ob_get_clean();

    ob_start();
    the_content();
    $content = wow_blog_place_blocks(ob_get_clean(), [
        ['after' => wow_blog_setting('card_after'), 'html' => wow_blog_setting('card_show') ? $cta_html : ''],
        ['after' => wow_blog_setting('video_after'), 'html' => wow_blog_shared_video()],
        ['after' => wow_blog_setting('player_after'), 'html' => wow_blog_player(wow_blog_setting('player_link'))],
    ]);
?>
<main class="blog-post">
    <header class="blog-post-head">
        <nav class="wedding-projects-breadcrumb blog-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url(wow_lang_home()); ?>"><?php pll_e('Main'); ?></a>
            <?php echo $arrow; ?>
            <a href="<?php echo esc_url(wow_blog_url()); ?>"><?php echo esc_html(wow_blog_t('Blog', 'Блог')); ?></a>
            <?php echo $arrow; ?>
            <span><?php the_title(); ?></span>
        </nav>
        <div class="blog-col">
            <h1 class="blog-article-title"><?php the_title(); ?></h1>
        </div>
    </header>

    <div class="blog-col blog-post-meta">
        <div class="blog-byline">
            <img class="blog-byline-avatar" src="<?php echo esc_url($avatar); ?>" alt="" width="48" height="48">
            <div class="blog-byline-text">
                <span class="blog-byline-name"><?php echo esc_html(wow_blog_setting('byline_name')); ?></span>
                <span class="blog-byline-role">
                    <?php echo esc_html(wow_blog_setting_text('byline_role')); ?>
                    <span aria-hidden="true">·</span>
                    <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
                </span>
            </div>
        </div>
    </div>

    <article class="blog-col blog-article">
        <div class="blog-content">
            <?php echo $content; ?>
        </div>

        <section class="blog-contacts">
            <h2 class="blog-contacts-title"><?php echo esc_html($contacts_title); ?></h2>
            <div class="blog-contacts-list">
                <div class="blog-contact">
                    <span class="blog-contact-label"><?php pll_e('E-mail'); ?></span>
                    <a class="blog-contact-value" href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                </div>
                <div class="blog-contact">
                    <span class="blog-contact-label"><?php echo esc_html(wow_blog_t('Phone', 'Телефон')); ?></span>
                    <a class="blog-contact-value" href="tel:<?php echo esc_attr(preg_replace('/[^\d+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
                </div>
                <a class="blog-contact-whatsapp" href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener"><?php echo $wa_icon; ?>WhatsApp</a>
            </div>
        </section>

        <footer class="blog-article-footer">
            <a class="blog-back" href="<?php echo esc_url(wow_blog_url()); ?>"><span aria-hidden="true">←</span> <?php echo esc_html(wow_blog_t('Back to the blog', 'Назад к блогу')); ?></a>
        </footer>
    </article>

    <?php
    $more_posts = new WP_Query(wow_blog_lang_args([
        'post_type'           => 'post',
        'posts_per_page'      => 3,
        'post__not_in'        => [$post_id],
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
    ]));
    if ($more_posts->have_posts()) : ?>
    <section class="blog-more">
        <h2 class="blog-more-title"><?php echo esc_html(wow_blog_t('Keep reading', 'Читайте также')); ?></h2>
        <div class="blog-grid">
            <?php while ($more_posts->have_posts()) : $more_posts->the_post(); get_template_part('template-parts/blog/card'); endwhile; wp_reset_postdata(); ?>
        </div>
    </section>
    <?php endif; ?>
</main>
<?php
endwhile;

get_footer();
