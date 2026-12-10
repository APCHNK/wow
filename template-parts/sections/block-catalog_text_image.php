<?php
/**
 * Catalog page text + image block (fields: group_catalog_text_image).
 * Title across the top; below it the text on the left and the photo on the
 * right, both starting at the same line. Nothing is printed while both the
 * title and the description are empty.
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
