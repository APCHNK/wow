<?php
/** Blog post card (list page and "Keep reading"): photo and title. Expects the post as the current post. */
$card_thumb = wow_blog_thumb(get_the_ID(), 'medium_large');
?>
<a class="blog-card" href="<?php the_permalink(); ?>">
    <span class="blog-card-img<?php echo $card_thumb ? '' : ' blog-card-img--empty'; ?>"><?php echo $card_thumb; ?></span>
    <h3 class="blog-card-title"><?php the_title(); ?></h3>
</a>
