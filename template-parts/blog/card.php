<?php
/** Blog post card (list page and "Keep reading"). Expects the post as the current post. */
$card_thumb = wow_blog_thumb(get_the_ID(), 'medium_large');
?>
<article class="blog-card">
    <a class="blog-card-link" href="<?php the_permalink(); ?>">
        <div class="blog-card-img<?php echo $card_thumb ? '' : ' blog-card-img--empty'; ?>">
            <?php echo $card_thumb; ?>
        </div>
        <div class="blog-card-body">
            <time class="blog-card-date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
            <h3 class="blog-card-title"><?php the_title(); ?></h3>
            <p class="blog-card-excerpt"><?php echo esc_html(wow_blog_excerpt(get_the_ID())); ?></p>
            <span class="blog-card-more"><?php echo esc_html(wow_blog_t('Read more', 'Читать')); ?> <span aria-hidden="true">→</span></span>
        </div>
    </a>
</article>
