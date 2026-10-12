<?php
$hero_subtitle_top = wow_field('hero_subtitle_top') ?: 'WE CREATE';
$hero_title = wow_field('hero_title') ?: 'WOW EVENT';
$hero_subtitle_bottom = wow_field('hero_subtitle_bottom') ?: 'IN THE WORLD';
$hero_video = wow_field('hero_video');
?>
<section class="hero" id="hero">
    <div class="hero-content">
        <span class="hero-subtitle"><?php echo esc_html($hero_subtitle_top); ?></span>
        <?php $h = wow_heading_tag(); ?><<?php echo $h; ?> class="hero-title"><?php echo esc_html($hero_title); ?></<?php echo $h; ?>>
        <span class="hero-subtitle"><?php echo esc_html($hero_subtitle_bottom); ?></span>
    </div>
    <div class="hero-video">
        <?php if ($hero_video) : ?>
            <mux-player playback-id="<?php echo esc_attr($hero_video); ?>" autoplay muted loop stream-type="on-demand" default-hidden-captions playback-rates="" no-hot-keys preload="auto" prefer-playback="mse" min-resolution="720p" max-resolution="1080p"></mux-player>
        <?php endif; ?>
    </div>
</section>
