<?php
/**
 * Catalog page text + image block (fields: group_catalog_text_image).
 * Title across the top; below it the text and a WhatsApp button on the left
 * and the photo on the right, both starting at the same line. Nothing is
 * printed while both the title and the description are empty.
 */
$ti_id    = get_queried_object_id();
$ti_title = trim((string) get_field('text_image_title', $ti_id));
$ti_desc  = trim((string) get_field('text_image_desc', $ti_id));
$ti_image = (int) get_field('text_image_image', $ti_id);
if ($ti_title === '' && $ti_desc === '') return;
?>
<section class="catalog-text-image<?php echo $ti_image ? '' : ' catalog-text-image--no-image'; ?>">
    <?php if ($ti_title !== '') : ?>
    <h2 class="catalog-text-image-title"><?php echo esc_html($ti_title); ?></h2>
    <?php endif; ?>
    <div class="catalog-text-image-row">
        <div class="catalog-text-image-info">
            <?php if ($ti_desc !== '') : ?>
            <div class="catalog-text-image-desc"><?php echo wp_kses_post($ti_desc); ?></div>
            <?php endif; ?>
            <a href="https://wa.me/34658574201" class="footer-btn catalog-text-image-btn">
                <span class="footer-btn-icon">
                    <svg width="52" height="52" viewBox="0 0 52 52" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M23.041 3.66051C24.5639 1.77659 27.4361 1.77659 28.959 3.66051L30.4696 5.52917C31.4158 6.69968 32.963 7.20242 34.4165 6.81161L36.7369 6.18771C39.0763 5.55872 41.4 7.24698 41.5247 9.66623L41.6484 12.0659C41.7259 13.569 42.6821 14.8852 44.0877 15.4234L46.3317 16.2825C48.594 17.1487 49.4816 19.8804 48.1605 21.9109L46.8501 23.925C46.0293 25.1866 46.0293 26.8134 46.8501 28.075L48.1605 30.0891C49.4816 32.1196 48.594 34.8513 46.3317 35.7175L44.0877 36.5766C42.6821 37.1148 41.7259 38.431 41.6484 39.9341L41.5247 42.3338C41.4 44.753 39.0763 46.4413 36.7369 45.8123L34.4165 45.1884C32.963 44.7976 31.4158 45.3003 30.4696 46.4708L28.959 48.3395C27.4361 50.2234 24.5639 50.2234 23.041 48.3395L21.5304 46.4708C20.5842 45.3003 19.037 44.7976 17.5835 45.1884L15.2631 45.8123C12.9237 46.4413 10.6 44.753 10.4753 42.3338L10.3516 39.9341C10.2741 38.431 9.31787 37.1148 7.91225 36.5766L5.66827 35.7175C3.40596 34.8513 2.51838 32.1196 3.8395 30.0891L5.14992 28.075C5.97075 26.8134 5.97075 25.1866 5.14992 23.925L3.8395 21.9109C2.51838 19.8804 3.40596 17.1487 5.66827 16.2825L7.91225 15.4234C9.31787 14.8852 10.2741 13.569 10.3516 12.0659L10.4753 9.66623C10.6 7.24698 12.9237 5.55872 15.2631 6.18771L17.5835 6.81161C19.037 7.20242 20.5842 6.69968 21.5304 5.52917L23.041 3.66051Z" fill="#D090FF"/>
                        <path d="M34.1758 26.8691L27.749 19.1572L27.2949 19.7031L32.0156 25.377L32.8789 26.415L16.6338 26.415L16.6338 27.3232L32.8789 27.3232L32.0156 28.3623L27.2949 34.0361L27.749 34.582L34.1758 26.8691Z" fill="black" stroke="black" stroke-width="1.26667"/>
                    </svg>
                </span>
                <span><?php pll_e('Contact us'); ?></span>
            </a>
        </div>
        <?php if ($ti_image) : ?>
        <div class="catalog-text-image-img">
            <?php echo wp_get_attachment_image($ti_image, 'large', false, [
                'loading' => 'lazy',
                'alt'     => wow_alt(get_post_meta($ti_image, '_wp_attachment_image_alt', true), $ti_title, get_the_title($ti_id)),
            ]); ?>
        </div>
        <?php endif; ?>
    </div>
</section>
