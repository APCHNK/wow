<?php
$hero_subtitle_top = wow_field('hero_subtitle_top') ?: 'WE CREATE';
$hero_title = wow_field('hero_title') ?: 'WOW EVENT';
$hero_subtitle_bottom = wow_field('hero_subtitle_bottom') ?: 'IN THE WORLD';
$hero_video = wow_field('hero_video');
$hero_h1 = trim((string) wow_field('hero_h1'));
?>
<section class="hero" id="hero">
    <div class="hero-content">
        <span class="hero-subtitle"><?php echo esc_html($hero_subtitle_top); ?></span>
        <?php if ($hero_h1) : ?>
        <div class="hero-title"><?php echo esc_html($hero_title); ?></div>
        <span class="hero-subtitle"><?php echo esc_html($hero_subtitle_bottom); ?></span>
        <?php $h = wow_heading_tag(); ?><<?php echo $h; ?> class="hero-seo-title"><?php echo esc_html($hero_h1); ?></<?php echo $h; ?>>
        <?php else : ?>
        <?php $h = wow_heading_tag(); ?><<?php echo $h; ?> class="hero-title"><?php echo esc_html($hero_title); ?></<?php echo $h; ?>>
        <span class="hero-subtitle"><?php echo esc_html($hero_subtitle_bottom); ?></span>
        <?php endif; ?>
    </div>
    <div class="hero-video">
        <?php if ($hero_video) : ?>
            <?php $poster = 'https://image.mux.com/' . rawurlencode($hero_video) . '/thumbnail.webp?width=1280&time=0'; ?>
            <mux-player data-lazy playback-id="<?php echo esc_attr($hero_video); ?>" poster="<?php echo esc_url($poster); ?>" autoplay muted loop stream-type="on-demand" default-hidden-captions playback-rates="" no-hot-keys preload="auto" prefer-playback="mse" min-resolution="720p" max-resolution="1080p"><img class="mux-poster" src="<?php echo esc_url($poster); ?>" alt="" fetchpriority="high" decoding="async"></mux-player>
        <?php endif; ?>
    </div>
</section>
