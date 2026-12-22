<?php
/**
 * Blog list: /blog/ (and post category / tag / date / author archives).
 * Routed here from inc/blog.php.
 */
get_header();

if (wow_is_blog_list()) {
    $blog_title = wow_blog_t('Blog', 'Блог');
    $blog_lead  = wow_blog_t('News, ideas and stories from the events we plan across Europe.', 'Новости, идеи и истории о мероприятиях, которые мы организуем по Европе.');
} else {
    $blog_title = wp_strip_all_tags(get_the_archive_title());
    $blog_lead  = wp_strip_all_tags(get_the_archive_description());
}
?>
<main class="blog-archive">
    <section class="blog-hero">
        <nav class="wedding-projects-breadcrumb blog-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url(wow_lang_home()); ?>"><?php pll_e('Main'); ?></a>
            <svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none" aria-hidden="true"><path d="M0.707031 0.707092L7.70703 7.70709L0.707031 14.7071" stroke="black" stroke-width="2"/></svg>
            <?php if (wow_is_blog_list()) : ?>
                <span><?php echo esc_html($blog_title); ?></span>
            <?php else : ?>
                <a href="<?php echo esc_url(wow_blog_url()); ?>"><?php echo esc_html(wow_blog_t('Blog', 'Блог')); ?></a>
                <svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none" aria-hidden="true"><path d="M0.707031 0.707092L7.70703 7.70709L0.707031 14.7071" stroke="black" stroke-width="2"/></svg>
                <span><?php echo esc_html($blog_title); ?></span>
            <?php endif; ?>
        </nav>
        <h1 class="blog-hero-title"><?php echo esc_html($blog_title); ?></h1>
        <?php if ($blog_lead) : ?><p class="blog-hero-lead"><?php echo esc_html($blog_lead); ?></p><?php endif; ?>
    </section>

    <?php
    global $wp_query;
    $blog_is_list = wow_is_blog_list();
    $blog_page    = max(1, (int) get_query_var('paged'));
    if ($blog_is_list && $blog_page === 1 && have_posts()) :
        $blog_avatar = get_site_icon_url(96) ?: home_url('/apple-touch-icon.png'); ?>
    <div class="blog-list-byline">
        <div class="blog-byline">
            <img class="blog-byline-avatar" src="<?php echo esc_url($blog_avatar); ?>" alt="" width="48" height="48">
            <div class="blog-byline-text">
                <span class="blog-byline-name"><?php echo esc_html(wow_blog_setting('byline_name')); ?></span>
                <span class="blog-byline-role"><?php echo esc_html(wow_blog_setting_text('byline_role')); ?></span>
            </div>
        </div>
    </div>

    <?php the_post(); // the newest article
    $blog_top_img = wow_blog_thumb(get_the_ID(), 'large'); ?>
    <a class="blog-top" href="<?php the_permalink(); ?>">
        <span class="blog-top-img"><?php echo $blog_top_img; ?></span>
        <span class="blog-top-body">
            <h2 class="blog-top-title"><?php the_title(); ?></h2>
            <span class="blog-top-button"><?php echo esc_html(wow_blog_t('Read', 'Читать')); ?> <span aria-hidden="true">→</span></span>
        </span>
    </a>
    <?php endif; ?>

    <?php if (have_posts()) : ?>
    <section class="blog-list">
        <?php if ($blog_is_list && $blog_page === 1) : ?>
        <h2 class="blog-list-title"><?php echo esc_html(wow_blog_t('Stay up to date', 'Будьте в курсе')); ?></h2>
        <p class="blog-list-lead"><?php echo esc_html(wow_blog_t('The latest articles', 'Самые свежие статьи')); ?></p>
        <?php endif; ?>
        <div class="blog-grid">
            <?php while (have_posts()) : the_post(); get_template_part('template-parts/blog/card'); endwhile; ?>
        </div>
        <?php if ($blog_is_list) :
            $blog_total = (int) $wp_query->found_posts + 1; // with the large one
            $blog_to    = min($blog_total, $blog_page * (int) $wp_query->get('posts_per_page') + 1);
            if ($wp_query->max_num_pages > 1) : ?>
        <div class="blog-more-posts">
            <p class="blog-count" aria-live="polite"><?php printf(
                esc_html(wow_blog_t('Showing %1$s of %2$s articles', 'Показано статей: %1$s из %2$s')),
                '<span class="blog-count-to">' . $blog_to . '</span>',
                $blog_total
            ); ?></p>
            <?php if ($blog_page < $wp_query->max_num_pages) : ?>
            <a class="blog-load-more" href="<?php echo esc_url(wow_blog_url() . 'page/' . ($blog_page + 1) . '/'); ?>"><?php echo esc_html(wow_blog_t('Load more', 'Показать ещё')); ?></a>
            <?php endif; ?>
        </div>
            <?php endif;
        else :
            $blog_pages = paginate_links(['type' => 'list', 'prev_text' => '←', 'next_text' => '→', 'mid_size' => 1]);
            if ($blog_pages) echo '<nav class="blog-pagination" aria-label="' . esc_attr(wow_blog_t('Pages', 'Страницы')) . '">' . $blog_pages . '</nav>';
        endif; ?>
    </section>
    <?php elseif (!$wp_query->post_count) : ?>
    <section class="blog-list">
        <p class="blog-empty"><?php echo esc_html(wow_blog_t('No articles yet.', 'Статей пока нет.')); ?></p>
    </section>
    <?php endif; ?>
</main>
<?php
get_footer();
