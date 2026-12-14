<?php
/**
 * Single blog post: /blog/<slug>/.
 * Breadcrumbs, H1, byline, featured image, the article, a card pointing to the
 * related service, contacts and three more articles.
 */
get_header();

$wa_url   = 'https://wa.me/34658574201';
$phone    = get_field('footer_phone', 'option') ?: '+34658574201';
$email    = get_field('footer_email', 'option') ?: 'info@golden5event.com';
$avatar   = get_site_icon_url(96) ?: home_url('/apple-touch-icon.png');
$arrow    = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none" aria-hidden="true"><path d="M0.707031 0.707092L7.70703 7.70709L0.707031 14.7071" stroke="black" stroke-width="2"/></svg>';

while (have_posts()) : the_post();
    $post_id  = get_the_ID();
    $cta_page = (int) get_field('blog_cta_page', $post_id);
    if ($cta_page && function_exists('pll_get_post')) $cta_page = (int) (pll_get_post($cta_page) ?: $cta_page);
    if ($cta_page && get_post_status($cta_page) !== 'publish') $cta_page = 0;
    $cta_tags = array_filter(array_map('trim', explode(',', (string) get_field('blog_cta_tags', $post_id))));

    // card image: the service page's banner, else the post's own image
    $cta_img = '';
    if ($cta_page) {
        foreach ((array) get_field('category_sections', $cta_page) as $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'archive_hero' || empty($row['archive_hero_image'])) continue;
            $img = $row['archive_hero_image'];
            $img_id = is_array($img) ? (int) ($img['ID'] ?? 0) : (is_numeric($img) ? (int) $img : attachment_url_to_postid((string) $img));
            if ($img_id) $cta_img = wp_get_attachment_image($img_id, 'medium_large', false, ['loading' => 'lazy', 'alt' => '']);
            break;
        }
    }
    if (!$cta_img) $cta_img = wow_blog_thumb($post_id, 'medium_large');
?>
<main class="blog-post">
    <nav class="wedding-projects-breadcrumb blog-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo esc_url(wow_lang_home()); ?>"><?php pll_e('Main'); ?></a>
        <?php echo $arrow; ?>
        <a href="<?php echo esc_url(wow_blog_url()); ?>"><?php echo esc_html(wow_blog_t('Blog', 'Блог')); ?></a>
        <?php echo $arrow; ?>
        <span><?php the_title(); ?></span>
    </nav>

    <article class="blog-article">
        <header class="blog-article-head">
            <h1 class="blog-article-title"><?php the_title(); ?></h1>
            <div class="blog-byline">
                <img class="blog-byline-avatar" src="<?php echo esc_url($avatar); ?>" alt="" width="48" height="48">
                <div class="blog-byline-text">
                    <span class="blog-byline-name">Golden5Event</span>
                    <span class="blog-byline-role"><?php echo esc_html(wow_blog_t('Luxury event planning & artist booking', 'Организация мероприятий и букинг артистов')); ?></span>
                </div>
                <time class="blog-byline-date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
            </div>
        </header>

        <?php if (has_post_thumbnail()) : ?>
        <figure class="blog-article-cover">
            <?php the_post_thumbnail('large', ['alt' => wow_alt(get_post_meta(get_post_thumbnail_id(), '_wp_attachment_image_alt', true), get_the_title())]); ?>
        </figure>
        <?php endif; ?>

        <div class="blog-content">
            <?php the_content(); ?>
        </div>

        <a class="blog-cta" href="<?php echo esc_url($cta_page ? get_permalink($cta_page) : $wa_url); ?>">
            <?php if ($cta_img) : ?><span class="blog-cta-img"><?php echo $cta_img; ?></span><?php endif; ?>
            <span class="blog-cta-body">
                <span class="blog-cta-eyebrow"><?php echo esc_html(wow_blog_t('Planning a similar event?', 'Планируете похожее мероприятие?')); ?></span>
                <span class="blog-cta-name"><?php echo esc_html($cta_page ? get_the_title($cta_page) : wow_blog_t('Talk to Golden5Event on WhatsApp', 'Напишите Golden5Event в WhatsApp')); ?></span>
                <?php if ($cta_tags) : ?>
                <span class="blog-cta-tags"><?php foreach ($cta_tags as $tag) echo '<span>#' . esc_html($tag) . '</span>'; ?></span>
                <?php endif; ?>
            </span>
            <span class="blog-cta-arrow" aria-hidden="true">→</span>
        </a>

        <section class="blog-contacts">
            <h2 class="blog-contacts-title"><?php echo esc_html(wow_blog_t('Contact Golden5Event', 'Связаться с Golden5Event')); ?></h2>
            <div class="blog-contacts-list">
                <a class="blog-contact" href="mailto:<?php echo esc_attr($email); ?>">
                    <span class="blog-contact-label"><?php pll_e('E-mail'); ?></span>
                    <span class="blog-contact-value"><?php echo esc_html($email); ?></span>
                </a>
                <a class="blog-contact" href="tel:<?php echo esc_attr(preg_replace('/[^\d+]/', '', $phone)); ?>">
                    <span class="blog-contact-label"><?php echo esc_html(wow_blog_t('Phone', 'Телефон')); ?></span>
                    <span class="blog-contact-value"><?php echo esc_html($phone); ?></span>
                </a>
                <a class="blog-contact blog-contact--whatsapp" href="<?php echo esc_url($wa_url); ?>">
                    <span class="blog-contact-label">WhatsApp</span>
                    <span class="blog-contact-value"><?php pll_e('Contact us'); ?></span>
                </a>
            </div>
        </section>

        <a class="blog-back" href="<?php echo esc_url(wow_blog_url()); ?>"><span aria-hidden="true">←</span> <?php echo esc_html(wow_blog_t('All articles', 'Все статьи')); ?></a>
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
