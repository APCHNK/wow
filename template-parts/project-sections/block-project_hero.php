<?php
$hero_image = get_sub_field('project_hero_image');
$hero_title = get_sub_field('project_hero_title');
$hero_desc = get_sub_field('project_hero_desc');
$categories = get_the_terms(get_the_ID(), 'project_category');
$category = !empty($categories) ? $categories[0] : null;

// project_category is registered non-public, so get_term_link() returns an
// unresolvable ?taxonomy=…&term=… URL. The term mirrors a project_catalog
// post (see wow_sync_catalog_to_term in functions.php) — resolve via the
// _synced_term_id meta, then fall back to matching slug. Once we have the
// catalog post we also surface its parent catalog as an extra crumb.
$catalog_post = null;
if ($category) {
    $catalog_q = get_posts([
        'post_type'      => 'project_catalog',
        'posts_per_page' => 1,
        'meta_key'       => '_synced_term_id',
        'meta_value'     => $category->term_id,
    ]);
    if (!empty($catalog_q)) {
        $catalog_post = $catalog_q[0];
    } else {
        $by_slug = get_page_by_path($category->slug, OBJECT, 'project_catalog');
        if ($by_slug) $catalog_post = $by_slug;
    }
}
$parent_catalog = ($catalog_post && $catalog_post->post_parent)
    ? get_post($catalog_post->post_parent)
    : null;
$category_url = $catalog_post ? get_permalink($catalog_post) : '';

$slug_label = static function ($slug): string {
    return ucwords(str_replace('-', ' ', (string) $slug));
};
?>
<section class="wedding-project-single-hero">
    <div class="wedding-project-single-img">
        <?php if (!empty($hero_image) && !empty($hero_image['url'])) : ?>
            <img src="<?php echo esc_url($hero_image['url']); ?>" alt="<?php echo esc_attr(wow_place_alt(wow_alt($hero_image['alt'] ?? '', $hero_title, get_the_title()))); ?>">
        <?php endif; ?>
    </div>

    <section class="wedding-projects-breadcrumb single">
        <a href="<?php echo home_url(); ?>"><?php pll_e('Main'); ?></a>
        <svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none">
            <path d="M0.707031 0.707092L7.70703 7.70709L0.707031 14.7071" stroke="black" stroke-width="2"/>
        </svg>
        <?php if ($parent_catalog) : ?>
            <a href="<?php echo esc_url(get_permalink($parent_catalog)); ?>"><?php echo esc_html($parent_catalog->post_title); ?></a>
            <svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none">
                <path d="M0.707031 0.707092L7.70703 7.70709L0.707031 14.7071" stroke="black" stroke-width="2"/>
            </svg>
        <?php endif; ?>
        <?php if ($catalog_post && $category_url) : ?>
            <a href="<?php echo esc_url($category_url); ?>"><?php echo esc_html($catalog_post->post_title); ?></a>
        <?php elseif ($category && $category_url) : ?>
            <a href="<?php echo esc_url($category_url); ?>"><?php echo esc_html($category->name); ?></a>
        <?php else : ?>
            <a href="<?php echo esc_url(get_post_type_archive_link('wedding_project')); ?>"><?php pll_e('Projects'); ?></a>
        <?php endif; ?>
        <svg xmlns="http://www.w3.org/2000/svg" width="10" height="16" viewBox="0 0 10 16" fill="none">
            <path d="M0.707031 0.707092L7.70703 7.70709L0.707031 14.7071" stroke="black" stroke-width="2"/>
        </svg>
        <span><?php echo esc_html(get_the_title()); ?></span>
    </section>

    <div class="wedding-project-single-info">
        <?php $h = wow_heading_tag(); ?><<?php echo $h; ?> class="wedding-project-single-title"><?php echo esc_html($hero_title ?: get_the_title()); ?></<?php echo $h; ?>>

        <?php if ($hero_desc) : ?>
        <div class="wedding-project-single-desc">
            <?php echo esc_html($hero_desc); ?>
            <a href="#full-content" class="wedding-project-single-readmore">
                <?php pll_e('READ MORE'); ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none">
                    <path d="M6.01875 16.5L4.6875 15.1688L10.8563 9L4.6875 2.83125L6.01875 1.5L13.5188 9L6.01875 16.5Z" fill="black"/>
                </svg>
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>
