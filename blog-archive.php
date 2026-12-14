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
        <h1 class="blog-hero-title"><?php echo esc_html($blog_title); ?></h1>
        <?php if ($blog_lead) : ?><p class="blog-hero-lead"><?php echo esc_html($blog_lead); ?></p><?php endif; ?>
    </section>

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

    <section class="blog-list">
        <?php if (have_posts()) : ?>
            <div class="blog-grid">
                <?php while (have_posts()) : the_post(); get_template_part('template-parts/blog/card'); endwhile; ?>
            </div>
            <?php
            $blog_pages = paginate_links([
                'type'      => 'list',
                'prev_text' => '←',
                'next_text' => '→',
                'mid_size'  => 1,
            ]);
            if ($blog_pages) echo '<nav class="blog-pagination" aria-label="' . esc_attr(wow_blog_t('Pages', 'Страницы')) . '">' . $blog_pages . '</nav>';
            ?>
        <?php else : ?>
            <p class="blog-empty"><?php echo esc_html(wow_blog_t('No articles yet.', 'Статей пока нет.')); ?></p>
        <?php endif; ?>
    </section>
</main>
<?php
get_footer();
