<?php $video_section_id = wow_field('video_section_file'); ?>
<section class="video-section" id="video-section">
    <?php if ($video_section_id) : ?>
        <?php $poster = 'https://image.mux.com/' . rawurlencode($video_section_id) . '/thumbnail.webp?width=1280&time=0'; ?>
        <mux-player data-lazy playback-id="<?php echo esc_attr($video_section_id); ?>" poster="<?php echo esc_url($poster); ?>" autoplay muted loop stream-type="on-demand" default-hidden-captions playback-rates="" no-hot-keys max-resolution="1080p"><img class="mux-poster" src="<?php echo esc_url($poster); ?>" alt="" loading="lazy" decoding="async"></mux-player>
    <?php endif; ?>
</section>
